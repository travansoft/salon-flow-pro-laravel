<?php

namespace App\Http\Requests\Registration;

use App\Services\TenantContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->get()?->id;

        return [
            'amount' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'paid_on' => ['required', 'date', 'before_or_equal:today', 'after:'.now()->subYear()->toDateString()],
            'mode' => ['required', Rule::in(['upi', 'neft', 'imps', 'rtgs'])],
            'utr' => [
                'required',
                'string',
                'min:6',
                'max:60',
                Rule::unique('payment_requests', 'utr')->where('tenant_id', $tenantId)->where('status', 'pending'),
            ],
            'months' => ['required', 'integer', 'min:1', 'max:12'],
            'plan_id' => ['nullable', 'integer', Rule::exists('plans', 'id')->where('is_active', true)],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'utr.unique' => 'A payment with this reference number is already awaiting review.',
        ];
    }
}
