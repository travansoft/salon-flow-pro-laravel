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
        ];
    }

    /** @return array<string, ?string> */
    public function settingValues(): array
    {
        $validated = $this->validated();

        return [
            PlatformSettingsService::TrialDays => (string) $validated['trial_days'],
            PlatformSettingsService::TrialPlanSlug => $validated['trial_plan_slug'],
        ];
    }
}
