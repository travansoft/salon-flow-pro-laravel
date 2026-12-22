<?php

namespace App\Http\Requests\Billing;

use App\Models\Bill;
use App\Rules\StaffEligibleForItem;
use App\Services\TenantContext;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBillRequest extends FormRequest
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
        $tenantId = app(TenantContext::class)->get()->id;

        return [
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'client_phone' => [
                Rule::requiredIf(fn (): bool => filled($this->input('client_name')) && blank($this->input('client_id'))),
                'nullable', 'string', 'max:20',
            ],
            'client_gst_number' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'bill_date' => ['nullable', 'date', 'before_or_equal:today'],
            'items' => [
                'nullable', 'array',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $billLineIds = $this->bill()->lineItems()->pluck('id')->all();

                    if (array_diff(array_keys((array) $value), $billLineIds) !== []) {
                        $fail('One or more items do not belong to this bill.');
                    }
                },
            ],
            'items.*.staff_profile_id' => [
                'required', 'integer',
                Rule::exists('staff_profiles', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    $lineItem = $this->bill()->lineItems()->find(explode('.', $attribute)[1]);

                    if (! $lineItem || ! $lineItem->service_id || $lineItem->service?->is_combo || (int) $value === $lineItem->staff_profile_id) {
                        return;
                    }

                    (new StaffEligibleForItem(fn (): ?int => $lineItem->service_id))->validate($attribute, $value, $fail);
                },
            ],
            'items.*.referred_by_staff_profile_id' => [
                'nullable', 'integer',
                Rule::exists('staff_profiles', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at'),
            ],
            'combo_split' => [
                'nullable', 'array',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $splittableIds = $this->bill()->lineItems()->whereNull('combo_group')
                        ->whereHas('service', fn ($query) => $query->where('is_combo', true))->pluck('id')->all();

                    if (array_diff(array_keys((array) $value), $splittableIds) !== []) {
                        $fail('Only a combo billed as a single line can be split.');
                    }
                },
            ],
            'combo_split.*' => ['array'],
            'combo_split.*.*' => [
                'nullable', 'integer',
                Rule::exists('staff_profiles', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * A line being split into its services gets its staff from the split, so
     * its own servicing-staff field is filled from the first chosen staff
     * member rather than required separately.
     */
    protected function prepareForValidation(): void
    {
        $comboSplit = array_map(fn ($staff) => array_filter((array) $staff, fn ($id) => $id !== null && $id !== ''), (array) $this->input('combo_split', []));
        $comboSplit = array_filter($comboSplit, fn (array $staff) => $staff !== []);
        $items = (array) $this->input('items', []);

        foreach ($comboSplit as $lineItemId => $staff) {
            $items[$lineItemId]['staff_profile_id'] = reset($staff);
        }

        $this->merge(['combo_split' => $comboSplit, 'items' => $items]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'items.*.staff_profile_id.required' => 'Staff is required for every line.',
        ];
    }

    private function bill(): Bill
    {
        /** @var Bill $bill */
        $bill = $this->route('bill');

        return $bill;
    }
}
