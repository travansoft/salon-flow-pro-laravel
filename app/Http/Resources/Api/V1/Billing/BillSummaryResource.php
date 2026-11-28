<?php

namespace App\Http\Resources\Api\V1\Billing;

use App\Models\Bill;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Bill */
class BillSummaryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'bill_number' => $this->bill_number,
            'invoice_number' => $this->invoiceNumber(),
            'status' => $this->status,
            'date' => $this->created_at?->toIso8601String(),
            'client' => [
                'id' => $this->client?->id,
                'name' => $this->client?->name,
                'phone' => $this->client?->phone,
            ],
            'billed_by' => $this->createdBy?->name,
            'total' => (float) $this->total,
            'amount_paid' => (float) $this->amount_paid,
            'amount_refunded' => (float) $this->amount_refunded,
            'balance_due' => (float) $this->balanceDue(),
        ];
    }
}
