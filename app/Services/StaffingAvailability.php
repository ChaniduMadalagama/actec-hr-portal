<?php

namespace App\Services;

use App\Models\LeaveRequest;
use App\Models\WorkshopAllocation;
use Illuminate\Http\Exceptions\HttpResponseException;

class StaffingAvailability
{
    public function confirm(
        array $technicianIds,
        string $start,
        string $end,
        bool $confirmed,
        ?int $workshopId = null,
        ?int $allocationId = null,
    ): void {
        $allocations = WorkshopAllocation::query()
            ->whereIn('user_id', $technicianIds)
            ->whereNull('cancelled_at')
            ->when($allocationId, fn ($query) => $query->whereKeyNot($allocationId))
            ->where('start_date', '<=', $end)
            ->whereRaw('COALESCE(end_date, start_date) >= ?', [$start])
            ->with(['user:id,name', 'workshop:id,name'])
            ->get();

        if ($allocations->contains(fn ($record) => $record->workshop_id === $workshopId
            && $record->start_date === $start && ($record->end_date ?? $record->start_date) === $end)) {
            throw new HttpResponseException(response()->json([
                'message' => 'This technician already has the same workshop allocation for these dates.',
            ], 422));
        }

        if ($confirmed) {
            return;
        }

        $leave = LeaveRequest::query()
            ->whereIn('user_id', $technicianIds)
            ->where('status', 'approved')
            ->where('start_date', '<=', $end)
            ->where('end_date', '>=', $start)
            ->with('user:id,name')
            ->get();

        $conflicts = $allocations->map(fn ($record) => sprintf(
            '%s is allocated to %s (%s to %s).',
            $record->user->name, $record->workshop->name, $record->start_date, $record->end_date ?? $record->start_date,
        ))->concat($leave->map(fn ($record) => sprintf(
            '%s has approved leave (%s to %s).',
            $record->user->name, $record->start_date, $record->end_date,
        )))->values();

        if ($conflicts->isNotEmpty()) {
            throw new HttpResponseException(response()->json([
                'message' => 'The selected staff have existing commitments.',
                'staffingConflicts' => $conflicts,
            ], 409));
        }
    }
}
