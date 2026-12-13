<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'clientName' => $this->client_name,
            'clientPhone' => $this->client_phone,
            'serviceAddress' => $this->service_address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'issueDescription' => $this->issue_description,
            'status' => $this->status,
            'acceptedBy' => $this->whenLoaded('acceptedBy', fn () => $this->acceptedBy?->name),
            'acceptedAt' => $this->accepted_at?->toIso8601String(),
            'jobType' => $this->job_type,
            'category' => $this->category,
            'assignedTo' => $this->assigned_to,
            'teamId' => $this->team_id,
            'scheduledAt' => $this->scheduled_at?->toIso8601String(),
            'technician' => new UserResource($this->whenLoaded('technician')),
            'team' => $this->whenLoaded('team'),
            'timeLogs' => TimeLogResource::collection($this->whenLoaded('timeLogs')),
            'timer' => $this->whenLoaded('sessions', function () {
                $session = $this->sessions->first();
                if (! $session) {
                    return null;
                }

                $paused = $this->status === 'paused';

                return [
                    'action' => $paused ? 'Paused' : 'Resumed',
                    'actor' => \App\Models\User::find($paused ? $session->paused_by : $session->started_by)?->name,
                ];
            }),
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
