<?php

namespace App\Http\Requests;

use App\Services\PlanPricing;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StartCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where('is_active', true)],
            'period' => ['required', Rule::in([PlanPricing::Monthly, PlanPricing::Yearly])],
            'gateway' => ['required', 'string', 'max:30'],
        ];
    }
}
