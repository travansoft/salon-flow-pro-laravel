<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Branch */
class BranchResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'invoice_prefix' => $this->invoice_prefix,
            'address' => $this->address,
            'phone' => $this->phone,
            'gst_state_code' => $this->gst_state_code,
            'is_active' => $this->is_active,
        ];
    }
}
