<?php

namespace App\Http\Requests\Services;

use App\Enums\CatalogItemType;
use App\Models\ServiceCategory;
use App\Services\TenantContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_bool($this->input('is_combo'))) {
            $this->merge(['is_combo' => (int) $this->boolean('is_combo')]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->get()->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'nullable', 'string', 'max:20',
                Rule::unique('services', 'code')->where('tenant_id', $tenantId)->whereNull('deleted_at'),
            ],
            'category_id' => [
                'nullable', 'integer',
                Rule::exists('service_categories', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at'),
            ],
            'price' => ['required_unless:is_combo,1', 'nullable', 'numeric', 'min:0'],
            'requires_rate_confirmation' => ['sometimes', 'boolean'],
            'duration_minutes' => [Rule::requiredIf(! $this->categoryIsProduct()), 'nullable', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
            'is_combo' => ['sometimes', 'boolean'],
            'combo_items' => ['required_if:is_combo,1', 'array', 'min:2'],
            'combo_items.*.service_id' => [
                'required', 'integer', 'distinct',
                Rule::exists('services', 'id')->where('tenant_id', $tenantId)->where('is_combo', 0)->where('is_active', 1)->whereNull('deleted_at'),
            ],
            'combo_items.*.price' => ['required', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'hsn_sac_code' => ['nullable', 'string', 'max:10'],

            'restrict_staff' => ['sometimes', 'boolean'],
            'staff_ids' => ['sometimes', 'array'],
            'staff_ids.*' => [
                'integer',
                Rule::exists('staff_profiles', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at'),
            ],
        ];
    }

    private function categoryIsProduct(): bool
    {
        $categoryId = $this->input('category_id');

        if (! is_numeric($categoryId)) {
            return false;
        }

        return ServiceCategory::query()
            ->whereKey((int) $categoryId)
            ->where('type', CatalogItemType::Product->value)
            ->exists();
    }
}
