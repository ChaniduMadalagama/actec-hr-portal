<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Services\OvertimeCalculator;
use App\Services\StaffingAvailability;
use App\Models\Team;
use App\Models\Job;
use App\Models\TimeLog;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Contracts\JobRepositoryInterface;
use App\Repositories\Contracts\TimeLogRepositoryInterface;
use App\Http\Resources\UserResource;
use App\Http\Resources\JobResource;
use App\Http\Resources\TimeLogResource;

class AdminController extends Controller
{
    protected UserRepositoryInterface $userRepository;
    protected JobRepositoryInterface $jobRepository;
    protected TimeLogRepositoryInterface $timeLogRepository;

    public function __construct(
        UserRepositoryInterface $userRepository,
        JobRepositoryInterface $jobRepository,
        TimeLogRepositoryInterface $timeLogRepository
    ) {
        $this->userRepository = $userRepository;
        $this->jobRepository = $jobRepository;
        $this->timeLogRepository = $timeLogRepository;
    }

    /**
     * Register a new technician.
     * System auto-generates a secure password and returns plain text credentials.
     */
    public function registerTechnician(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'username' => 'required|string|max:255|unique:users',
        ]);

        $plainPassword = Str::random(12);

        $user = $this->userRepository->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'username' => $validated['username'],
            'password' => Hash::make($plainPassword),
            'role' => 'technician',
            'current_status' => 'off_duty',
        ]);

        return response()->json([
            'message' => 'Technician registered successfully.',
            'username' => $user->username,
            'password' => $plainPassword,
            'user' => new UserResource($user),
        ], 201);
    }

    /**
     * List all technicians with their live status.
     */
    public function listTechnicians()
    {
        $technicians = $this->userRepository->getTechniciansWithLiveStatus();
        return UserResource::collection($technicians);
    }

    /**
     * Create a new repair job.
     */
    public function createJob(Request $request, StaffingAvailability $availability)
    {
        $validated = $request->validate([
            'clientName' => 'required|string|max:255',
            'clientPhone' => 'required|string|max:20',
            'serviceAddress' => 'required|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'issueDescription' => 'required|string',
            'assignedTo' => 'nullable|exists:users,id',
            'teamId' => 'nullable|exists:teams,id',
            'scheduledAt' => 'required|date',
            'jobType' => 'nullable|in:personal,subcontract',
            'category' => 'nullable|string|max:100',
        ]);

        $staff = empty($validated['teamId'])
            ? []
            : Team::findOrFail($validated['teamId'])->members()->pluck('users.id')->all();
        if (! empty($validated['assignedTo'])) {
            $staff[] = $validated['assignedTo'];
        }
        $scheduled = CarbonImmutable::parse($validated['scheduledAt'], 'Asia/Colombo')->setTimezone('Asia/Colombo');
        $day = $scheduled->toDateString();
        $availability->confirm(array_unique($staff), $day, $day, $request->boolean('confirm_conflicts'));

        // Convert key names from camelCase (API request payload) to snake_case (DB columns)
        $job = $this->jobRepository->create([
            'client_name' => $validated['clientName'],
            'client_phone' => $validated['clientPhone'],
            'service_address' => $validated['serviceAddress'],
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'issue_description' => $validated['issueDescription'],
            'assigned_to' => $validated['assignedTo'] ?? null,
            'team_id' => $validated['teamId'] ?? null,
            'scheduled_at' => $scheduled->utc(),
            'status' => 'pending',
            'job_type' => $validated['jobType'] ?? 'personal',
            'category' => $validated['category'] ?? null,
        ]);

        $job->load(['technician', 'team']);

        return response()->json(new JobResource($job), 201);
    }

    public function correctDispatch(Request $request, Job $job, StaffingAvailability $availability)
    {
        $data = $request->validate([
            'action' => 'required|in:update,cancel',
            'reason' => 'required|string|max:500',
            'scheduledAt' => 'required_if:action,update|date',
            'assignedTo' => ['nullable', 'prohibits:teamId', Rule::exists('users', 'id')->where('role', 'technician')],
            'teamId' => 'nullable|exists:teams,id',
        ]);

        $updatedJob = DB::transaction(function () use ($job, $request, $data, $availability) {
            $job = Job::query()->lockForUpdate()->findOrFail($job->id);
            abort_unless($job->status === 'pending' && ! $job->timeLogs()->exists(), 409,
                'Only pending jobs without check-ins can be changed here.');
            $fields = ['assigned_to', 'team_id', 'scheduled_at', 'status', 'accepted_at', 'accepted_by'];
            $previous = $job->only($fields);

            if ($data['action'] === 'cancel') {
                $job->status = 'cancelled';
            } else {
                $assignedTo = $data['assignedTo'] ?? null;
                $teamId = $data['teamId'] ?? null;
                $staff = $teamId ? Team::findOrFail($teamId)->members()->pluck('users.id')->all() : array_filter([$assignedTo]);
                $scheduled = CarbonImmutable::parse($data['scheduledAt'], 'Asia/Colombo')->setTimezone('Asia/Colombo');
                $day = $scheduled->toDateString();
                $availability->confirm($staff, $day, $day, $request->boolean('confirm_conflicts'));
                if ((int) $job->assigned_to !== (int) $assignedTo || (int) $job->team_id !== (int) $teamId) {
                    $job->fill(['accepted_at' => null, 'accepted_by' => null]);
                }
                $job->fill(['assigned_to' => $assignedTo, 'team_id' => $teamId, 'scheduled_at' => $scheduled->utc()]);
            }

            if ($job->isDirty()) {
                $job->save();
                DB::table('dispatch_changes')->insert([
                    'job_id' => $job->id,
                    'changed_by' => $request->user()->id,
                    'reason' => $data['reason'],
                    'previous' => json_encode($previous, JSON_THROW_ON_ERROR),
                    'updated' => json_encode($job->only($fields), JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            }

            return $job->load(['technician', 'team:id,name', 'acceptedBy:id,name']);
        }, 3);

        return new JobResource($updatedJob);
    }

    public function dispatchJob(Job $job)
    {
        $job->load(['technician', 'team:id,name', 'acceptedBy:id,name', 'timeLogs.technician:id,name']);
        $changes = DB::table('dispatch_changes')
            ->leftJoin('users', 'users.id', '=', 'dispatch_changes.changed_by')
            ->where('dispatch_changes.job_id', $job->id)
            ->orderBy('dispatch_changes.created_at')
            ->orderBy('dispatch_changes.id')
            ->get(['dispatch_changes.created_at', 'dispatch_changes.reason', 'users.name as actor']);

        return response()->json([
            'job' => new JobResource($job),
            'changes' => $changes->map(fn ($change) => [
                'at' => CarbonImmutable::parse($change->created_at, 'UTC')->toIso8601String(),
                'reason' => $change->reason,
                'actor' => $change->actor,
            ]),
        ]);
    }

    /**
     * Get all jobs with filtering options (status, date, technician).
     */
    public function listJobs(Request $request)
    {
        $filters = [
            'status' => $request->query('status'),
            'date' => $request->query('date'),
            'technician_id' => $request->query('technicianId'), // Accept camelCase query param
        ];

        $jobs = $this->jobRepository->all($filters);
        return JobResource::collection($jobs);
    }

    /**
     * Get all time logs showing check-in/out times, duration, and matching coordinates.
     */
    public function listTimeTrackingLogs()
    {
        $logs = $this->timeLogRepository->all();
        return TimeLogResource::collection($logs);
    }

    /**
     * Reset technician password.
     */
    public function resetTechnicianPassword($id)
    {
        $user = $this->userRepository->find($id);
        if (!$user || $user->role !== 'technician') {
            return response()->json(['message' => 'Technician not found.'], 404);
        }

        $plainPassword = Str::random(12);
        $user->password = Hash::make($plainPassword);
        $user->save();

        return response()->json([
            'message' => 'Password reset successfully.',
            'username' => $user->username,
            'password' => $plainPassword,
        ], 200);
    }

    public function closeMissedCheckout(Request $request, TimeLog $timeLog, OvertimeCalculator $overtime)
    {
        $data = $request->validate([
            'check_out' => 'required|date',
            'check_in' => 'nullable|date',
            'reason' => 'required|string|max:500',
        ]);
        $checkout = CarbonImmutable::parse($data['check_out'], 'Asia/Colombo')->utc();

        $log = DB::transaction(function () use ($request, $timeLog, $data, $checkout, $overtime) {
            $job = Job::query()->lockForUpdate()->findOrFail($timeLog->job_id);
            $log = TimeLog::query()->lockForUpdate()->findOrFail($timeLog->id);
            abort_if($log->check_out_time !== null, 409, 'This time log has already been closed.');

            $checkIn = empty($data['check_in'])
                ? $log->check_in_time->toImmutable()
                : CarbonImmutable::parse($data['check_in'], 'Asia/Colombo')->utc();
            if ($checkout->lessThanOrEqualTo($checkIn) || $checkout->isFuture()) {
                throw ValidationException::withMessages(['check_out' => 'Checkout must be after check-in and cannot be in the future.']);
            }

            $technician = User::query()->lockForUpdate()->findOrFail($log->technician_id);
            $overlap = TimeLog::query()->where('technician_id', $technician->id)->whereKeyNot($log->id)
                ->where('check_in_time', '<', $checkout)
                ->where(fn ($query) => $query->whereNull('check_out_time')->orWhere('check_out_time', '>', $checkIn))
                ->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['check_in' => 'This correction overlaps another time log for the technician.']);
            }

            $fields = ['check_in_time', 'check_out_time', 'total_hours', 'regular_hours', 'ot_hours'];
            $previous = $log->only($fields);
            $sessions = $job->sessions()->orderBy('start_time')->get();
            $first = $sessions->first();
            if ($first && $checkIn->lessThan($first->start_time)) {
                if ($job->timeLogs()->count() > 1 || ! $first->start_time->equalTo($log->check_in_time)) {
                    throw ValidationException::withMessages(['check_in' => 'Check-in cannot precede the first recorded shared job session.']);
                }
                $first->update(['start_time' => $checkIn]);
            }

            $log->check_in_time = $checkIn;
            $log->fill($overtime->calculate($log, $sessions, $checkout) + ['check_out_time' => $checkout])->save();
            if (! TimeLog::query()->where('technician_id', $technician->id)->whereNull('check_out_time')->exists()) {
                $technician->update(['current_status' => 'off_duty']);
            }

            if (! $job->timeLogs()->whereNull('check_out_time')->exists()) {
                $lastCheckout = CarbonImmutable::parse($job->timeLogs()->max('check_out_time'), 'UTC');
                $job->sessions()->whereNull('end_time')->get()->each(fn ($session) =>
                    $session->update(['end_time' => $lastCheckout->max($session->start_time)]));
                $job->update(['status' => 'completed']);
            }

            DB::table('time_log_changes')->insert([
                'time_log_id' => $log->id, 'changed_by' => $request->user()->id,
                'action' => 'close_checkout', 'reason' => $data['reason'],
                'previous' => json_encode($previous, JSON_THROW_ON_ERROR),
                'updated' => json_encode($log->only($fields), JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);

            return $log;
        }, 3);

        return response()->json(['timeLog' => new TimeLogResource($log)]);
    }

    /**
     * Admin manual override for Overtime (OT) hours.
     */
    public function overrideTimeLog(Request $request, $id, OvertimeCalculator $overtime)
    {
        $validated = $request->validate([
            'ot_hours' => 'required|numeric|min:0|decimal:0,2',
        ]);

        $log = \App\Models\TimeLog::findOrFail($id);
        
        $log = $overtime->override($log, (float) $validated['ot_hours']);

        return response()->json([
            'message' => 'Time log updated successfully.',
            'timeLog' => new TimeLogResource($log),
        ], 200);
    }
}

