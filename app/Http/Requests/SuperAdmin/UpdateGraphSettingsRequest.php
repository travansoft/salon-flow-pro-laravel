<?php

namespace App\Http\Requests\SuperAdmin;

use App\Services\MailSettingsService;
use App\Services\PlatformSettingsService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGraphSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $secretSaved = app(MailSettingsService::class)->current()['graph_secret_saved'];

        return [
            'tenant_id' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'client_id' => ['required', 'uuid'],
            'client_secret' => ['nullable', Rule::requiredIf(! $secretSaved), 'string', 'max:255'],
        ];
    }

    /** @return array<string, ?string> */
    public function settingValues(): array
    {
        $validated = $this->validated();

        return [
            PlatformSettingsService::MailGraphTenantId => $validated['tenant_id'],
            PlatformSettingsService::MailGraphClientId => $validated['client_id'],
            PlatformSettingsService::MailGraphClientSecret => $validated['client_secret'] ?? null,
        ];
    }
}
