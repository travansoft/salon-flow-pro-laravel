<?php

namespace App\Http\Resources\Api\V1\Billing;

use App\Models\Bill;
use App\Models\BillLineItem;
use App\Services\NumberToWords;
use Illuminate\Http\Request;

/** @mixin Bill */
class BillResource extends BillSummaryResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'branch' => $this->branch?->name,
            'notes' => $this->notes,
            'prices_include_gst' => (bool) $this->prices_include_gst,
            'subtotal' => (float) $this->subtotal,
            'discount_percent' => (float) $this->discount_percent,
            'discount_amount' => (float) $this->discount_amount,
            'taxable_amount' => (float) bcsub((string) $this->subtotal, (string) $this->discount_amount, 2),
            'tax_amount' => (float) $this->tax_amount,
            'cgst_amount' => (float) $this->cgst_amount,
            'sgst_amount' => (float) $this->sgst_amount,
            'igst_amount' => (float) $this->igst_amount,
            'total_in_words' => NumberToWords::rupees((float) $this->total),
            'has_missing_staff' => $this->hasMissingServiceStaff(),
            'client' => [
                'id' => $this->client?->id,
                'name' => $this->client?->name,
                'phone' => $this->client?->phone,
                'gst_number' => $this->client?->gst_number,
            ],
            'gst_breakup' => collect($this->gstBreakdownByRate())->map(fn (array $amounts, string|int $rate): array => [
                'rate' => (float) $rate,
                'taxable' => (float) $amounts['taxable'],
                'cgst' => (float) $amounts['cgst'],
                'sgst' => (float) $amounts['sgst'],
                'igst' => (float) $amounts['igst'],
            ])->values(),
            'items' => $this->lineItems->map(fn (BillLineItem $item): array => [
                'id' => $item->id,
                'service_id' => $item->service_id,
                'description' => $item->description,
                'quantity' => (int) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'tax_rate' => (float) $item->tax_rate,
                'line_total' => (float) $item->line_total,
                'discount_amount' => (float) $item->discount_amount,
                'tax_amount' => (float) bcadd(bcadd((string) $item->cgst_amount, (string) $item->sgst_amount, 2), (string) $item->igst_amount, 2),
                'combo_group' => $item->combo_group,
                'staff' => $item->staffProfile ? ['id' => $item->staffProfile->id, 'name' => $item->staffProfile->name] : null,
                'referred_by' => $item->referredByStaffProfile ? ['id' => $item->referredByStaffProfile->id, 'name' => $item->referredByStaffProfile->name] : null,
            ])->values(),
            'payments' => $this->payments->map(fn ($payment): array => [
                'id' => $payment->id,
                'method' => $payment->method,
                'amount' => (float) $payment->amount,
                'paid_at' => $payment->created_at?->toIso8601String(),
            ])->values(),
            'refunds' => $this->refunds->map(fn ($refund): array => [
                'id' => $refund->id,
                'amount' => (float) $refund->amount,
                'method' => $refund->method,
                'reason' => $refund->reason,
                'refunded_at' => $refund->created_at?->toIso8601String(),
            ])->values(),
            'audit' => $this->auditTrail->map(fn ($audit): array => [
                'action' => $audit->action,
                'field' => $audit->field,
                'old_value' => $audit->old_value,
                'new_value' => $audit->new_value,
                'changed_by' => $audit->changedBy?->name,
                'at' => $audit->created_at?->toIso8601String(),
            ])->values(),
        ];
    }
}
