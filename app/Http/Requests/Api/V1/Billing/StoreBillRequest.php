<?php

namespace App\Http\Requests\Api\V1\Billing;

use App\Http\Requests\Billing\SettleQuickBillRequest;
use Illuminate\Validation\Rule;

class StoreBillRequest extends SettleQuickBillRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = parent::rules();

        unset($rules['payment_method']);

        return [
            ...$rules,
            'payments' => ['nullable', 'array'],
            'payments.*.method' => ['required', Rule::in(['cash', 'card', 'upi'])],
            'payments.*.amount' => ['required', 'numeric', 'min:0.01'],
        ];
    }
}
