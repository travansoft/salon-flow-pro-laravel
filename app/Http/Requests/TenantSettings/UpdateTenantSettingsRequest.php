<?php

namespace App\Http\Requests\TenantSettings;

use App\Models\Branch;
use App\Services\InvoiceNumber;
use App\Services\TenantContext;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTenantSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'legal_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'gst_number' => ['nullable', 'string', 'regex:/^\d{2}[A-Z]{5}\d{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/'],
            'gst_state_code' => ['nullable', 'string', 'size:2'],
            'default_gst_rate' => ['sometimes', 'required', 'numeric', 'min:0', 'max:100'],
            'gst_inclusive' => ['sometimes', 'required', 'boolean'],
            'short_invoice_number' => [
                'sometimes', 'required', 'boolean',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value && $this->hasLongBranchPrefix()) {
                        $fail('The short format needs every branch invoice prefix to be '.InvoiceNumber::ShortPrefixLength.' characters or fewer. Shorten the prefixes first.');
                    }
                },
            ],
            'check_staff_availability' => ['sometimes', 'required', 'boolean'],
            'print_logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,svg', 'max:500'],
            'ui_logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,svg', 'max:500'],
            'remove_print_logo' => ['sometimes', 'boolean'],
            'remove_ui_logo' => ['sometimes', 'boolean'],
        ];
    }

    private function hasLongBranchPrefix(): bool
    {
        return Branch::query()
            ->where('tenant_id', app(TenantContext::class)->get()->id)
            ->pluck('invoice_prefix')
            ->contains(fn (string $prefix): bool => strlen($prefix) > InvoiceNumber::ShortPrefixLength);
    }
}
