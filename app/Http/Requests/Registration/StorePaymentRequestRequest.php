<?php

namespace App\Http\Requests\Registration;

use App\Services\SalonSubscriptionService;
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
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['amount', 'months', 'plan_id'])) {
                return;
            }

            $tenant = app(TenantContext::class)->get();

            if ($tenant === null) {
                return;
            }

            $months = (int) $this->input('months');
            $minimum = app(SalonSubscriptionService::class)->minimumAmount(
                $tenant,
                filled($this->input('plan_id')) ? (int) $this->input('plan_id') : null,
                $months,
            );

            if ($minimum !== null && (float) $this->input('amount') < $minimum - 0.01) {
                $validator->errors()->add('amount', "The amount looks lower than the plan price for {$months} ".($months === 1 ? 'month' : 'months').'.');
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
        ];
    }
}
