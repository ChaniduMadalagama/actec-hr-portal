<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Job;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JobSessionController extends Controller
{
    public function pause(Request $request, int $id)
    {
        return $this->transition($request, $id, 'in-progress', 'paused');
    }

    public function resume(Request $request, int $id)
    {
        return $this->transition($request, $id, 'paused', 'in-progress');
    }

    private function transition(Request $request, int $id, string $from, string $to)
    {
        $coordinates = $request->validate([
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);
        $userId = $request->user()->id;

        return DB::transaction(function () use ($id, $userId, $coordinates, $from, $to) {
            $job = Job::query()->lockForUpdate()->findOrFail($id);
            abort_unless($job->assigned_to === $userId || $job->team?->members->contains($userId), 403);

            abort_if($job->team_id && $job->team?->leader()?->id !== $userId, 403,
                'Only the team leader can change the shared timer.');
            abort_unless($job->timeLogs()->where('technician_id', $userId)->whereNull('check_out_time')->exists(),
                409, 'Check in before changing the job timer.');

            if ($job->status === $to) {
                return response()->json(['job' => $job]);
            }

            abort_unless($job->status === $from, 409, 'The job is not in a state that supports this action.');

            $now = now();
            if ($to === 'paused') {
                $open = $job->sessions()->whereNull('end_time')->first();
                if (! $open) {
                    $legacyStart = $job->timeLogs()->whereNull('check_out_time')->min('check_in_time');
                    abort_unless($legacyStart, 409, 'Check in before pausing the job.');
                    $open = $job->sessions()->make(['start_time' => $legacyStart]);
                }
                $open->fill([
                    'end_time' => $now,
                    'paused_by' => $userId,
                    'end_lat' => $coordinates['latitude'] ?? null,
                    'end_lng' => $coordinates['longitude'] ?? null,
                ])->save();
            } else {
                $job->sessions()->firstOrCreate(['end_time' => null], [
                    'start_time' => $now,
                    'started_by' => $userId,
                    'start_lat' => $coordinates['latitude'] ?? null,
                    'start_lng' => $coordinates['longitude'] ?? null,
                ]);
            }

            $job->update(['status' => $to]);

            return response()->json([
                'message' => $to === 'paused' ? 'Job paused successfully.' : 'Job resumed successfully.',
                'job' => $job,
            ]);
        });
    }
}
