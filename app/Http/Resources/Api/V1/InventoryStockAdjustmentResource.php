<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryStockAdjustmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'quantity_delta' => (float) $this->quantity_delta,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'reason' => $this->reason,
            'adjusted_by' => $this->adjustedBy?->name,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
