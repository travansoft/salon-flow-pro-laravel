<?php

namespace App\Http\Requests\SuperAdmin;

use App\Enums\PlanFeature;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:plans,slug'],
            'price_monthly' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'price_yearly' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'extra_branch_price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'max_users' => ['required', 'integer', 'min:1', 'max:1000'],
            'max_branches' => ['required', 'integer', 'min:1', 'max:1000'],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', Rule::in(PlanFeature::values())],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, mixed> */
    public function planData(): array
    {
        $data = $this->validated();

        $data['features'] = $data['features'] ?? [];
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $this->boolean('is_active');
        $data['is_featured'] = $this->boolean('is_featured');

        return $data;
    }
}
