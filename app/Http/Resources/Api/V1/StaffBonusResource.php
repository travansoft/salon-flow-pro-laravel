<?php

namespace App\Http\Resources\Api\V1;

use App\Models\StaffIncentive;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StaffIncentive */
class StaffBonusResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'staff_profile_id' => $this->staff_profile_id,
            'staff_name' => $this->staffProfile?->name,
            'amount' => (float) $this->amount,
            'reason' => $this->reason,
            'awarded_date' => $this->awarded_date->toDateString(),
        ];
    }
}
