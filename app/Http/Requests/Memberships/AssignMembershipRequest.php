<?php

namespace App\Http\Requests\Memberships;

use App\Services\TenantContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignMembershipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->get()->id;

        return [
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at')],
            'plan_id' => ['required', 'integer', Rule::exists('membership_plans', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at')],
            'starts_on' => ['nullable', 'date'],
            'bill_id' => ['nullable', 'integer', Rule::exists('bills', 'id')->where('tenant_id', $tenantId)],
            'payment_method' => ['nullable', Rule::in(['cash', 'card', 'upi'])],
            'staff_profile_id' => [
                'nullable', 'integer', 'required_with:payment_method',
                Rule::exists('staff_profiles', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at'),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'staff_profile_id.required_with' => 'Staff is required for every line.',
        ];
    }
}
