<?php

namespace App\Http\Requests\SuperAdmin;

use App\Services\PlatformSettingsService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSmtpSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'encryption' => ['required', Rule::in(['none', 'tls', 'ssl'])],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, ?string> */
    public function settingValues(): array
    {
        $validated = $this->validated();

        return [
            PlatformSettingsService::MailHost => $validated['host'],
            PlatformSettingsService::MailPort => (string) $validated['port'],
            PlatformSettingsService::MailEncryption => $validated['encryption'],
            PlatformSettingsService::MailUsername => $validated['username'] ?? null,
            PlatformSettingsService::MailPassword => $validated['password'] ?? null,
        ];
    }
}
