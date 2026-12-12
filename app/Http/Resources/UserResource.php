<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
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
            'name' => $this->name,
            'email' => $this->email,
            'username' => $this->username,
            'role' => $this->role,
            'currentStatus' => $this->current_status,
            'lastSeenAt' => $this->last_seen_at?->toIso8601String(),
            'maxOtHours' => $this->max_ot_hours,
            'lastLat' => $this->last_lat,
            'lastLng' => $this->last_lng,
            'lastLocationUpdatedAt' => $this->last_location_updated_at,
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
