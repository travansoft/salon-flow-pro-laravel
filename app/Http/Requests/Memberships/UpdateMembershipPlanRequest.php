<?php

namespace App\Http\Requests\Memberships;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMembershipPlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'fee' => ['sometimes', 'numeric', 'min:0'],
            'duration_years' => ['sometimes', 'integer', 'min:1', 'max:20'],
            'discount_percent' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'applies_to_products' => ['sometimes', 'boolean'],
            'stackable' => ['sometimes', 'boolean'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
