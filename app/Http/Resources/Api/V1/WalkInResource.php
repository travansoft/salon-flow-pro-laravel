<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalkInResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'status' => $this->status,
            'joined_at' => $this->joined_at?->toIso8601String(),
            'client_id' => $this->client_id,
            'service_id' => $this->service_id,
            'service_name' => $this->service?->name,
            'assigned_staff_profile_id' => $this->assigned_staff_profile_id,
            'assigned_staff_name' => $this->assignedStaffProfile?->name,
            'appointment_id' => $this->appointment_id,
        ];
    }
}
