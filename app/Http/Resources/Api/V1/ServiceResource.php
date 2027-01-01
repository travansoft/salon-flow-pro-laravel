<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Service;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Service */
class ServiceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $defaultGstRate = (float) app(TenantContext::class)->get()->default_gst_rate;

        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type()->value,
            'category' => $this->category ? ['id' => $this->category->id, 'name' => $this->category->name] : null,
            'price' => (float) $this->price,
            'tax_rate' => $this->taxRateOn() === null ? null : (float) $this->taxRateOn(),
            'effective_tax_rate' => (float) $this->effectiveTaxRate($defaultGstRate),
            'hsn_sac_code' => $this->hsn_sac_code,
            'duration_minutes' => (int) $this->duration_minutes,
            'is_active' => $this->is_active,
            'is_combo' => $this->is_combo,
            'requires_rate_confirmation' => $this->requires_rate_confirmation,
            'combo_items' => $this->whenLoaded('comboItems', fn () => $this->comboItems->map(fn ($item): array => [
                'service_id' => $item->component_service_id,
                'name' => $item->component?->name,
                'price' => (float) $item->price,
            ])->values()),
            'restrict_staff' => (bool) $this->restrict_staff,
            'staff_ids' => $this->resource->loadMissing('staff')->staff->pluck('id')->values(),
        ];
    }
}
