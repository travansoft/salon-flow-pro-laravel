<?php

namespace App\Http\Requests\Billing;

use App\Services\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PreviewBillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->canAny(['billing.create', 'billing.backfill']);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->get()->id;
        $ownService = Rule::exists('services', 'id')->where('tenant_id', $tenantId);

        return [
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')->where('tenant_id', $tenantId)],
            'client_phone' => ['nullable', 'string', 'max:30'],
            'client_gst_number' => ['nullable', 'string', 'max:20'],
            'bill_date' => ['nullable', 'date'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['nullable', 'string', 'max:255'],
            'items.*.service_id' => ['nullable', 'integer', $ownService],
            'items.*.components' => ['sometimes', 'array'],
            'items.*.components.*.service_id' => ['required', 'integer', $ownService],
            'items.*.quantity' => ['sometimes', 'integer', 'min:1'],
            'items.*.unit_price' => ['sometimes', 'numeric', 'min:0'],
            'items.*.tax_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
