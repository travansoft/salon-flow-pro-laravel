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
            'launch_offer_enabled' => ['required', 'boolean'],
            'launch_offer_days' => ['required', 'integer', 'min:1', 'max:365'],
            'launch_offer_limit' => ['required', 'integer', 'min:1', 'max:10000'],
        ];
    }

    /** @return array<string, ?string> */
    public function settingValues(): array
    {
        $validated = $this->validated();

        return [
            PlatformSettingsService::TrialDays => (string) $validated['trial_days'],
            PlatformSettingsService::TrialPlanSlug => $validated['trial_plan_slug'],
            PlatformSettingsService::LaunchOfferEnabled => $validated['launch_offer_enabled'] ? '1' : '0',
            PlatformSettingsService::LaunchOfferDays => (string) $validated['launch_offer_days'],
            PlatformSettingsService::LaunchOfferLimit => (string) $validated['launch_offer_limit'],
        ];
    }
}
