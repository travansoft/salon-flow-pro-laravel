<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryStockPurchaseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_name' => $this->product?->name,
            'unit' => $this->product?->unit,
            'quantity' => (float) $this->quantity,
            'unit_cost' => (float) $this->unit_cost,
            'total_cost' => round((float) $this->quantity * (float) $this->unit_cost, 2),
            'supplier_name' => $this->supplier_name,
            'invoice_no' => $this->invoice_no,
            'purchased_at' => $this->purchased_at?->toDateString(),
            'created_by' => $this->createdBy?->name,
        ];
    }
}
