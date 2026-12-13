<?php

namespace App\Repositories\Eloquent;

use App\Models\Job;
use App\Repositories\Contracts\JobRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Carbon\CarbonImmutable;

class EloquentJobRepository implements JobRepositoryInterface
{
    public function create(array $data): Job
    {
        return Job::create($data);
    }

    public function find(int $id): ?Job
    {
        return Job::find($id);
    }

    public function all(array $filters = []): Collection
    {
        $query = Job::query();

        if (($filters['status'] ?? null) === 'active') {
            $query->whereIn('status', ['in-route', 'in-progress', 'paused']);
        } elseif (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['technician_id']) && $filters['technician_id'] !== '') {
            $query->where('assigned_to', $filters['technician_id']);
        }

        if (isset($filters['date']) && $filters['date'] !== '') {
            $date = CarbonImmutable::parse($filters['date'], 'Asia/Colombo')->startOfDay();
            $query->where('scheduled_at', '>=', $date->utc())
                ->where('scheduled_at', '<', $date->addDay()->utc());
        }

        return $query->with(['technician', 'team:id,name', 'acceptedBy:id,name'])->orderBy('scheduled_at', 'asc')->get();
    }

    public function getAssignedJobs(int $technicianId, bool $includeCompleted = false): Collection
    {
        $statuses = ['pending', 'in-route', 'in-progress', 'paused'];
        if ($includeCompleted) {
            $statuses[] = 'completed';
        }

        return Job::where(function($query) use ($technicianId) {
                $query->where('assigned_to', $technicianId)
                      ->orWhereHas('team.members', function($q) use ($technicianId) {
                          $q->where('users.id', $technicianId);
                      })
                      ->orWhereHas('timeLogs', function ($q) use ($technicianId) {
                          $q->where('technician_id', $technicianId);
                      });
            })
            ->whereIn('status', $statuses)
            ->with(['technician', 'team.members'])
            ->orderBy('scheduled_at', 'asc')
            ->get();
    }

    public function updateStatus(int $id, string $status): ?Job
    {
        $job = Job::find($id);
        if ($job) {
            $job->update(['status' => $status]);
        }
        return $job;
    }
}
