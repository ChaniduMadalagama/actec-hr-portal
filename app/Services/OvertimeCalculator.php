<?php

namespace App\Services;

use App\Models\TimeLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OvertimeCalculator
{
    /**
     * Called inside checkout's transaction, with the job locked.
     * Weekly breakdown values are integer hundredths of an hour.
     */
    public function calculate(TimeLog $log, Collection $sessions, CarbonInterface $checkout): array
    {
        $technician = User::query()->lockForUpdate()->findOrFail($log->technician_id);
        $timezone = config('overtime.timezone');
        $checkIn = $log->check_in_time->toImmutable()->setTimezone($timezone);
        $checkOut = $checkout->toImmutable()->setTimezone($timezone);
        $days = $this->workedSecondsByDay($checkIn, $checkOut, $sessions);
        $poyaDates = array_fill_keys(config('overtime.poya_dates'), true);
        $weeks = [];
        $seconds = 0;
        $worked = 0;
        $regular = 0;

        foreach ($days as $date => $daySeconds) {
            $day = CarbonImmutable::parse($date, $timezone);
            $week = $this->weekStart($day);
            $seconds += $daySeconds;
            $roundedWorked = (int) round($seconds / 36);
            $dayWorked = $roundedWorked - $worked;
            $worked = $roundedWorked;
            $poya = isset($poyaDates[$date]);
            $dayRegular = $poya || $day->isWeekend()
                ? 0
                : min($dayWorked, (int) round(config('overtime.regular_hours_per_day') * 100));

            $regular += $dayRegular;
            $weeks[$week] ??= ['worked' => 0, 'eligible' => 0, 'credited' => 0, 'capped' => 0, 'poya' => 0];
            $weeks[$week]['worked'] += $dayWorked;
            $weeks[$week]['eligible'] += $dayWorked - $dayRegular;
            $weeks[$week]['poya'] += $poya ? $dayWorked : 0;
        }

        $used = $this->creditedByWeek($log, array_keys($weeks), lock: true);
        $cap = $this->cap($technician);
        foreach ($weeks as $week => &$part) {
            $part['credited'] = min($part['eligible'], max(0, $cap - $used[$week]));
            $part['capped'] = $part['eligible'] - $part['credited'];
        }
        unset($part);

        return [
            'total_hours' => $worked / 100,
            'regular_hours' => $regular / 100,
            'ot_hours' => array_sum(array_column($weeks, 'credited')) / 100,
            'overtime_breakdown' => $weeks,
        ];
    }

    public function override(TimeLog $log, float $hours): TimeLog
    {
        return DB::transaction(function () use ($log, $hours) {
            $technician = User::query()->lockForUpdate()->findOrFail($log->technician_id);
            $log = TimeLog::query()->lockForUpdate()->findOrFail($log->id);
            $requested = (int) round($hours * 100);
            if ($log->check_out_time === null || $requested > (int) round($log->total_hours * 100)) {
                throw ValidationException::withMessages([
                    'ot_hours' => 'Overtime can only be adjusted on a completed log and cannot exceed its worked hours.',
                ]);
            }

            $weeks = $log->overtime_breakdown ?? [
                $this->weekStart($log->check_in_time) => [
                    'worked' => (int) round($log->total_hours * 100),
                    'eligible' => null, 'credited' => (int) round($log->ot_hours * 100),
                    'capped' => 0, 'poya' => 0,
                ],
            ];
            $used = $this->creditedByWeek($log, array_keys($weeks), lock: true);
            $cap = $this->cap($technician);
            $remaining = $requested;
            foreach ($weeks as $week => &$part) {
                $part['credited'] = min($remaining, $part['worked'], max(0, $cap - $used[$week]));
                $remaining -= $part['credited'];
            }
            unset($part);

            if ($remaining > 0) {
                throw ValidationException::withMessages([
                    'ot_hours' => 'This adjustment exceeds the available weekly overtime allowance.',
                ]);
            }

            $log->update([
                'ot_hours' => $requested / 100,
                'overtime_breakdown' => $weeks,
                'is_manual_override' => true,
            ]);

            return $log;
        }, 3);
    }

    public function currentWeek(User $technician): array
    {
        $week = $this->weekStart(now());
        $used = $this->creditedByWeek(new TimeLog(['technician_id' => $technician->id]), [$week]);
        $cap = $this->cap($technician);
        $start = CarbonImmutable::parse($week, config('overtime.timezone'));

        return [
            'weekStart' => $week,
            'weekEnd' => $start->addDays(6)->toDateString(),
            'capHours' => $cap / 100,
            'creditedHours' => $used[$week] / 100,
            'remainingHours' => max(0, $cap - $used[$week]) / 100,
        ];
    }

    private function workedSecondsByDay(CarbonImmutable $checkIn, CarbonImmutable $checkOut, Collection $sessions): array
    {
        $days = [];
        $cursor = $checkIn;
        $intervals = $sessions->isEmpty()
            ? [[$checkIn, $checkOut]]
            : $sessions->map(fn ($session) => [
                $session->start_time->toImmutable()->setTimezone($checkIn->timezone),
                $session->end_time?->toImmutable()->setTimezone($checkIn->timezone) ?? $checkOut,
            ]);

        foreach ($intervals as [$start, $end]) {
            $start = $cursor->max($start);
            $end = $checkOut->min($end);
            while ($start->lessThan($end)) {
                $date = $start->toDateString();
                $boundary = $end->min($start->startOfDay()->addDay());
                $days[$date] = ($days[$date] ?? 0) + $start->diffInSeconds($boundary);
                $start = $boundary;
                $cursor = $boundary;
            }
        }

        return $days;
    }

    private function creditedByWeek(TimeLog $log, array $weeks, bool $lock = false): array
    {
        $used = array_fill_keys($weeks, 0);
        if ($weeks === []) {
            return $used;
        }

        $zone = config('overtime.timezone');
        $start = CarbonImmutable::parse(min($weeks), $zone)->utc();
        $end = CarbonImmutable::parse(max($weeks), $zone)->addWeek()->utc();
        $previous = TimeLog::query()
            ->where('technician_id', $log->technician_id)
            ->when($log->exists, fn ($query) => $query->where('id', '!=', $log->id))
            ->where('check_in_time', '<', $end)
            ->where('check_out_time', '>=', $start)
            ->where('ot_hours', '>', 0)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get(['check_in_time', 'ot_hours', 'overtime_breakdown']);

        foreach ($previous as $entry) {
            if ($entry->overtime_breakdown === null) {
                $week = $this->weekStart($entry->check_in_time);
                if (isset($used[$week])) {
                    $used[$week] += (int) round($entry->ot_hours * 100);
                }
                continue;
            }

            foreach ($entry->overtime_breakdown as $week => $part) {
                if (isset($used[$week])) {
                    $used[$week] += $part['credited'];
                }
            }
        }

        return $used;
    }

    private function cap(User $technician): int
    {
        $limit = config('overtime.weekly_cap_hours');

        return (int) round(max(0, min($limit, $technician->max_ot_hours ?? $limit)) * 100);
    }

    private function weekStart(CarbonInterface $date): string
    {
        return $date->toImmutable()->setTimezone(config('overtime.timezone'))->startOfWeek(CarbonInterface::MONDAY)->toDateString();
    }
}
