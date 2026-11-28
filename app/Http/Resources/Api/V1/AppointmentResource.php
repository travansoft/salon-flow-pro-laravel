<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $staffNames = $this->staffProfiles->pluck('name', 'id');

        return [
            'id' => $this->id,
            'status' => $this->status,
            'start_at' => $this->start_at->toIso8601String(),
            'end_at' => $this->end_at->toIso8601String(),
            'notes' => $this->notes,
            'cancellation_reason' => $this->cancellation_reason,
            'client' => [
                'id' => $this->client->id,
                'name' => $this->client->name,
                'phone' => $this->client->phone,
                'is_frequent_no_show' => (bool) $this->client->is_frequent_no_show,
            ],
            'services' => $this->services->map(fn ($service): array => [
                'id' => $service->id,
                'name' => $service->name,
                'staff_profile_id' => $service->pivot->staff_profile_id,
                'staff_name' => $staffNames->get($service->pivot->staff_profile_id),
                'price' => (float) $service->pivot->price_at_booking,
                'duration_minutes' => (int) $service->pivot->duration_minutes_at_booking,
            ])->values(),
            'total' => (float) $this->services->sum('pivot.price_at_booking'),
        ];
    }
}
