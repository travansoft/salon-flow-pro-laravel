<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'gst_number' => $this->gst_number,
            'family_link' => $this->family_link,
            'notes' => $this->notes,
            'is_frequent_no_show' => (bool) $this->is_frequent_no_show,
            'created_at' => $this->created_at?->toIso8601String(),
            'history' => $this->whenLoaded('history', fn () => $this->history->values()),
            'favourite_services' => $this->whenLoaded('favouriteServices', fn () => $this->favouriteServices->map(fn (array $favourite): array => [
                'service_id' => $favourite['service_id'],
                'name' => $favourite['name'],
                'count' => $favourite['count'],
            ])->values()),
            'visits' => $this->whenLoaded('appointments', fn () => $this->appointments->map(fn ($appointment): array => [
                'id' => $appointment->id,
                'status' => $appointment->status,
                'start_at' => $appointment->start_at->toIso8601String(),
                'services' => $appointment->services->pluck('name')->values(),
            ])->values()),
        ];
    }
}
