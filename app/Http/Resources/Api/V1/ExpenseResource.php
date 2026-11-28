<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Expense */
class ExpenseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'description' => $this->description,
            'party_name' => $this->party_name,
            'gst_number' => $this->gst_number,
            'category' => $this->category ? ['id' => $this->category->id, 'name' => $this->category->name] : null,
            'payment_method' => $this->payment_method,
            'base_amount' => (float) $this->base_amount,
            'gst_amount' => (float) $this->gst_amount,
            'amount' => (float) $this->amount,
            'is_recurring' => $this->is_recurring,
            'recurrence_interval' => $this->recurrence_interval,
            'expense_date' => $this->expense_date->format('Y-m-d'),
            'has_receipt' => $this->receipt_path !== null,
        ];
    }
}
