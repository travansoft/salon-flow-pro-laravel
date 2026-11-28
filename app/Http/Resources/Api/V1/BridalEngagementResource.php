<?php

namespace App\Http\Resources\Api\V1;

use App\Models\BridalEngagement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BridalEngagement */
class BridalEngagementResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_name' => $this->event_name,
            'event_date' => $this->event_date?->toDateString(),
            'status' => $this->status,
            'client' => $this->whenLoaded('client', fn (): ?array => $this->client ? [
                'id' => $this->client->id,
                'name' => $this->client->name,
                'phone' => $this->client->phone,
            ] : null),
            'venue_type' => $this->venue_type?->value,
            'home_location' => $this->home_location,
            'has_studio_trial' => $this->has_studio_trial,
            'trial_date' => $this->trial_date?->toDateString(),
            'ready_time' => $this->ready_time ? substr((string) $this->ready_time, 0, 5) : null,
            'total_amount' => (float) $this->total_amount,
            'advance_amount' => (float) $this->advance_amount,
            'balance_amount' => (float) $this->balanceAmount(),
            'guest_makeup_count' => $this->guest_makeup_count,
            'groom_makeup' => $this->groom_makeup,
            'dress_type' => $this->dress_type?->value,
            'saree_drapist_name' => $this->saree_drapist_name,
            'notes' => $this->notes,
            'billed_amount' => $this->whenLoaded('bills', fn (): float => (float) $this->billedAmount()),
        ];
    }
}
