<?php

namespace App\Http\Requests\SuperAdmin;

use App\Services\PlatformSettingsService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubscriptionSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'trial_plan_slug' => ['required', 'string', Rule::exists('plans', 'slug')->where('is_active', true)],
            'upi_enabled' => ['sometimes', 'boolean'],
            'upi_id' => ['nullable', 'required_if_accepted:upi_enabled', 'string', 'max:100'],
            'upi_qr' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
            'remove_upi_qr' => ['sometimes', 'boolean'],
            'bank_enabled' => ['sometimes', 'boolean'],
            'bank_holder' => ['nullable', 'required_if_accepted:bank_enabled', 'string', 'max:150'],
            'bank_account_number' => ['nullable', 'required_if_accepted:bank_enabled', 'string', 'max:40'],
            'bank_ifsc' => ['nullable', 'required_if_accepted:bank_enabled', 'string', 'max:20'],
            'bank_name' => ['nullable', 'string', 'max:150'],
            'bank_branch' => ['nullable', 'string', 'max:150'],
            'bank_account_type' => ['nullable', 'string', 'max:30'],
            'payment_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, ?string> */
    public function settingValues(): array
    {
        $validated = $this->validated();

        return [
            PlatformSettingsService::TrialDays => (string) $validated['trial_days'],
            PlatformSettingsService::TrialPlanSlug => $validated['trial_plan_slug'],
            PlatformSettingsService::UpiEnabled => $this->boolean('upi_enabled') ? '1' : '0',
            PlatformSettingsService::UpiId => $validated['upi_id'] ?? null,
            PlatformSettingsService::BankEnabled => $this->boolean('bank_enabled') ? '1' : '0',
            PlatformSettingsService::BankHolder => $validated['bank_holder'] ?? null,
            PlatformSettingsService::BankAccountNumber => $validated['bank_account_number'] ?? null,
            PlatformSettingsService::BankIfsc => $validated['bank_ifsc'] ?? null,
            PlatformSettingsService::BankName => $validated['bank_name'] ?? null,
            PlatformSettingsService::BankBranch => $validated['bank_branch'] ?? null,
            PlatformSettingsService::BankAccountType => $validated['bank_account_type'] ?? null,
            PlatformSettingsService::PaymentNote => $validated['payment_note'] ?? null,
        ];
    }
}
