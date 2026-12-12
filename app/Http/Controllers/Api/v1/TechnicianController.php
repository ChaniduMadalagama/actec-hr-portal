<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Job;
use Illuminate\Http\Request;
use App\Repositories\Contracts\JobRepositoryInterface;
use App\Repositories\Contracts\TimeLogRepositoryInterface;
use App\Http\Resources\JobResource;
use App\Http\Resources\TimeLogResource;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TechnicianController extends Controller
{
    protected JobRepositoryInterface $jobRepository;
    protected TimeLogRepositoryInterface $timeLogRepository;

    public function __construct(
        JobRepositoryInterface $jobRepository,
        TimeLogRepositoryInterface $timeLogRepository
    ) {
        $this->jobRepository = $jobRepository;
        $this->timeLogRepository = $timeLogRepository;
    }

    /**
     * List all active and scheduled jobs assigned to the authenticated technician.
     */
    public function assignedJobs(Request $request)
    {
        $technicianId = $request->user()->id;
        $jobs = $this->jobRepository->getAssignedJobs($technicianId, $request->boolean('include_completed'));
        return JobResource::collection($jobs);
    }

    /**
     * Detailed view of a specific job.
     */
    public function jobDetails(Request $request, $id)
    {
        $job = $this->jobRepository->find($id);

        if (!$job) {
            return response()->json([
                'message' => 'Job not found.'
            ], 404);
        }

        $userId = $request->user()->id;
        if ($job->assigned_to !== $userId && ! $job->team?->members->contains($userId)) {
            return response()->json([
                'message' => 'Forbidden: This job is not assigned to you.'
            ], 403);
        }

        $job->load(['technician', 'team.members', 'timeLogs']);

        return new JobResource($job);
    }

    /**
     * Update live location for technician.
     */
    public function updateLocation(Request $request)
    {
        $validated = $request->validate([
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $user = $request->user();
        $updates = ['last_seen_at' => now()];
        if ($user->current_status === 'on_duty' && isset($validated['latitude'], $validated['longitude'])) {
            $updates['last_lat'] = $validated['latitude'];
            $updates['last_lng'] = $validated['longitude'];
            $updates['last_location_updated_at'] = now();
        }
        $user->forceFill($updates)->save();

        return response()->json([
            'message' => 'Technician activity updated.',
            'currentStatus' => $user->current_status,
        ]);
    }

    public function accept(Request $request, int $id)
    {
        $userId = $request->user()->id;

        return DB::transaction(function () use ($id, $userId) {
            $job = Job::query()->lockForUpdate()->findOrFail($id);
            abort_unless($job->assigned_to === $userId || $job->team?->members->contains($userId), 403);
            abort_unless($job->status === 'pending', 409, 'Only pending jobs can be accepted.');

            if ($job->accepted_at === null) {
                $job->update(['accepted_at' => now(), 'accepted_by' => $userId]);
            }

            return new JobResource($job);
        });
    }

    /**
     * Transition job status to 'in-route' when technician starts traveling.
     */
    public function startRoute(Request $request, $id)
    {
        $job = $this->jobRepository->find($id);

        if (!$job) {
            return response()->json([
                'message' => 'Job not found.'
            ], 404);
        }

        $user = $request->user();
        $isAssignedDirectly = $job->assigned_to === $user->id;
        $isTeamMember = $job->team_id && $job->team->members->contains($user->id);

        if (!$isAssignedDirectly && !$isTeamMember) {
            return response()->json([
                'message' => 'Forbidden: This job is not assigned to you or your team.'
            ], 403);
        }

        if ($job->status !== 'pending') {
            return response()->json([
                'message' => 'Job route cannot be started because it is already ' . $job->status . '.'
            ], 400);
        }

        $coordinates = $request->validate([
            'latitude' => 'required_with:longitude|nullable|numeric|between:-90,90',
            'longitude' => 'required_with:latitude|nullable|numeric|between:-180,180',
        ]);

        $job = DB::transaction(function () use ($job, $user, $coordinates) {
            $job = Job::query()->lockForUpdate()->findOrFail($job->id);
            abort_unless($job->status === 'pending', 409, 'The job is already in progress.');
            $job->update([
                'status' => 'in-route',
                'accepted_at' => $job->accepted_at ?? now(),
                'accepted_by' => $job->accepted_by ?? $user->id,
            ]);
            $attributes = ['current_status' => 'on_duty'];
            if (isset($coordinates['latitude'], $coordinates['longitude'])) {
                $attributes['last_lat'] = $coordinates['latitude'];
                $attributes['last_lng'] = $coordinates['longitude'];
                $attributes['last_location_updated_at'] = now();
            }
            $user->forceFill($attributes)->save();

            return $job;
        });

        return new JobResource($job);
    }

    public function checkIn(Request $request, $id)
    {
        $job = $this->jobRepository->find($id);

        if (!$job) {
            return response()->json([
                'message' => 'Job not found.'
            ], 404);
        }

        // Check if user is assigned directly, or if they are part of the team assigned to this job
        $user = $request->user();
        $isAssignedDirectly = $job->assigned_to === $user->id;
        $isTeamMember = $job->team_id && $job->team->members->contains($user->id);

        if (!$isAssignedDirectly && !$isTeamMember) {
            return response()->json([
                'message' => 'Forbidden: This job is not assigned to you or your team.'
            ], 403);
        }

        // Concurrency rule: check if technician has an active open log
        if ($this->timeLogRepository->hasActiveLog($user->id)) {
            return response()->json([
                'message' => 'Concurrency Error: You are already checked into another job. Please check out first.'
            ], 400);
        }

        $validated = $request->validate([
            'hardware_timestamp' => 'required|date',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'member_ids' => 'nullable|array',
            'member_ids.*' => 'integer|exists:users,id',
        ]);

        if ($this->isOutsideJobSite($job, $validated)) {
            return response()->json([
                'message' => 'Location Validation Failed: You must be on-site to check in.',
            ], 400);
        }

        $serverTime = Carbon::now();
        $deviceTime = Carbon::parse($validated['hardware_timestamp']);
        $variance = abs($serverTime->diffInSeconds($deviceTime));
        $tamperFlag = $variance > 300; 

        $timeLog = DB::transaction(function () use ($job, $user, $validated, $serverTime, $tamperFlag, $isTeamMember) {
            $job = Job::query()->lockForUpdate()->findOrFail($job->id);
            abort_if(in_array($job->status, ['paused', 'completed'], true), 409, 'This job is paused or completed.');

            // Check in current user (Leader / Technician)
            $timeLog = $this->timeLogRepository->createCheckIn($job->id, $user->id, [
                'check_in_time' => $serverTime,
                'check_in_lat' => $validated['latitude'] ?? null,
                'check_in_lng' => $validated['longitude'] ?? null,
                'device_tamper_flag' => $tamperFlag,
            ]);
            $user->update(['current_status' => 'on_duty']);

            // Team Leader Selective Check-In Logic
            if ($isTeamMember && $job->team->leader() && $job->team->leader()->id === $user->id) {
                $selectedIds = $validated['member_ids'] ?? [];
                foreach ($job->team->members as $member) {
                    if ($member->id !== $user->id && in_array($member->id, $selectedIds) && !$this->timeLogRepository->hasActiveLog($member->id)) {
                        $this->timeLogRepository->createCheckIn($job->id, $member->id, [
                            'check_in_time' => $serverTime,
                            'check_in_lat' => $validated['latitude'] ?? null,
                            'check_in_lng' => $validated['longitude'] ?? null,
                            'device_tamper_flag' => $tamperFlag,
                        ]);
                        $member->update(['current_status' => 'on_duty']);
                    }
                }
            }

            $job->sessions()->firstOrCreate(['end_time' => null], [
                'start_time' => $serverTime,
                'start_lat' => $validated['latitude'] ?? null,
                'start_lng' => $validated['longitude'] ?? null,
            ]);

            // Update Job state to in-progress
            $this->jobRepository->updateStatus($job->id, 'in-progress');

            return $timeLog;
        });

        return response()->json([
            'message' => 'Checked in successfully.',
            'timeLog' => new TimeLogResource($timeLog),
        ], 200);
    }

    /**
     * Check out from a job.
     */
    public function checkOut(Request $request, $id)
    {
        $job = $this->jobRepository->find($id);

        if (!$job) {
            return response()->json([
                'message' => 'Job not found.'
            ], 404);
        }

        $user = $request->user();
        $isAssignedDirectly = $job->assigned_to === $user->id;
        $isTeamMember = $job->team_id && $job->team->members->contains($user->id);

        if (!$isAssignedDirectly && !$isTeamMember) {
            return response()->json([
                'message' => 'Forbidden: This job is not assigned to you or your team.'
            ], 403);
        }

        // Ensure there is an active log for this job
        $timeLog = $this->timeLogRepository->getActiveLogForJob($job->id, $user->id);
        if (!$timeLog) {
            return response()->json([
                'message' => 'State Error: No active check-in session found for this job.'
            ], 400);
        }

        $validated = $request->validate([
            'hardware_timestamp' => 'required|date',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'member_ids' => 'nullable|array',
            'member_ids.*' => 'integer|exists:users,id',
        ]);

        if ($this->isOutsideJobSite($job, $validated)) {
            return response()->json([
                'message' => 'Location Validation Failed: You must be on-site to check out.',
            ], 400);
        }

        $serverTime = Carbon::now();
        $deviceTime = Carbon::parse($validated['hardware_timestamp']);
        $variance = abs($serverTime->diffInSeconds($deviceTime));
        $tamperFlag = $timeLog->device_tamper_flag || ($variance > 300); 

        $sessions = $job->sessions()->orderBy('start_time')->get();

        // Helper to checkout a specific user log
        $checkoutUserLog = function($userId, $userTimeLog, $isTampered) use ($job, $serverTime, $validated, $sessions) {
            $checkInTime = Carbon::parse($userTimeLog->check_in_time);
            $cursor = $checkInTime->copy();
            $seconds = 0;
            foreach ($sessions as $session) {
                $start = $cursor->max($session->start_time);
                $end = $serverTime->min($session->end_time ?? $serverTime);
                if ($end->greaterThan($start)) {
                    $seconds += $start->diffInSeconds($end);
                    $cursor = $end;
                }
            }
            // Older records may have no work sessions. Keep their elapsed-time calculation.
            $totalHours = round(($sessions->isEmpty() ? $checkInTime->diffInSeconds($serverTime) : $seconds) / 3600, 2);
            $standardDailyHours = 8.0;
            $regularHours = min($totalHours, $standardDailyHours);
            $otHours = max(0, $totalHours - $standardDailyHours);

            if ($checkInTime->isWeekend()) {
                $otHours = $totalHours;
                $regularHours = 0;
            }

            return $this->timeLogRepository->updateCheckOut($job->id, $userId, [
                'check_out_time' => $serverTime,
                'check_out_lat' => $validated['latitude'] ?? null,
                'check_out_lng' => $validated['longitude'] ?? null,
                'total_hours' => $totalHours,
                'regular_hours' => $regularHours,
                'ot_hours' => $otHours,
                'device_tamper_flag' => $isTampered,
            ]);
        };

        // Checkout current user
        $timeLog = $checkoutUserLog($user->id, $timeLog, $tamperFlag);
        $user->update(['current_status' => 'off_duty']);

        // Team Leader Selective Check-Out Logic
        if ($isTeamMember && $job->team->leader() && $job->team->leader()->id === $user->id) {
            $selectedIds = $validated['member_ids'] ?? [];
            foreach ($job->team->members as $member) {
                if ($member->id !== $user->id && (empty($selectedIds) || in_array($member->id, $selectedIds))) {
                    $memberLog = $this->timeLogRepository->getActiveLogForJob($job->id, $member->id);
                    if ($memberLog) {
                        $checkoutUserLog($member->id, $memberLog, $memberLog->device_tamper_flag || $variance > 300);
                        $member->update(['current_status' => 'off_duty']);
                    }
                }
            }
        }

        if (! $job->timeLogs()->whereNull('check_out_time')->exists()) {
            $job->sessions()->whereNull('end_time')->update([
                'end_time' => $serverTime,
                'end_lat' => $validated['latitude'] ?? null,
                'end_lng' => $validated['longitude'] ?? null,
            ]);
            $this->jobRepository->updateStatus($job->id, 'completed');
        }

        return response()->json([
            'message' => 'Checked out successfully.',
            'timeLog' => new TimeLogResource($timeLog->fresh()),
        ], 200);
    }

    private function isOutsideJobSite(Job $job, array $coordinates): bool
    {
        if ($job->latitude === null || $job->longitude === null) {
            return false;
        }

        return ! isset($coordinates['latitude'], $coordinates['longitude'])
            || $this->calculateDistance(
                $job->latitude,
                $job->longitude,
                (float) $coordinates['latitude'],
                (float) $coordinates['longitude'],
            ) > 500;
    }

    /**
     * Compute distance between two coordinates in meters (Haversine formula).
     */
    private function calculateDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000; // in meters

        $latDelta = deg2rad($lat2 - $lat1);
        $lngDelta = deg2rad($lng2 - $lng1);

        $a = sin($latDelta / 2) * sin($latDelta / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($lngDelta / 2) * sin($lngDelta / 2);

        $c = 2 * atan2(sqrt($a), sqrt(max(0, 1 - $a)));

        return $earthRadius * $c;
    }
    /**
     * Get the authenticated technician's own time logs (for OT tracking).
     */
    public function myTimeLogs(Request $request)
    {
        $user = $request->user();
        
        $logs = $this->timeLogRepository->all()
            ->where('technician_id', $user->id)
            ->sortByDesc('created_at')
            ->values();

        return \App\Http\Resources\TimeLogResource::collection($logs);
    }
}
