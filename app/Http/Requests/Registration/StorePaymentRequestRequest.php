<?php

namespace App\Http\Requests\Registration;

use App\Models\Plan;
use App\Services\PlanPricing;
use App\Services\TenantContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)],
            'period' => ['required', Rule::in([PlanPricing::Monthly, PlanPricing::Yearly])],
            'paid_on' => ['required', 'date', 'before_or_equal:today', 'after:'.now()->subYear()->toDateString()],
            'mode' => ['required', Rule::in(['upi', 'neft', 'imps', 'rtgs'])],
            'utr' => [
                'required',
                'string',
                'min:6',
                'max:60',
                Rule::unique('payment_requests', 'utr')->where('tenant_id', $tenantId)->where('status', 'pending'),
            ],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['plan_id', 'period'])) {
                return;
            }

            if ($this->input('period') !== PlanPricing::Yearly) {
                return;
            }

            $plan = Plan::query()->find((int) $this->input('plan_id'));

            if ($plan !== null && ! app(PlanPricing::class)->supportsYearly($plan)) {
                $validator->errors()->add('period', 'Yearly billing is not available for this plan.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'utr.unique' => 'A payment with this reference number is already awaiting review.',
            'plan_id.required' => 'Please choose a plan.',
        ];
    }
}
