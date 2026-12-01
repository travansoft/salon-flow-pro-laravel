<?php

namespace App\Http\Requests\SuperAdmin;

use App\Services\MailSettingsService;
use App\Services\PlatformSettingsService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmailSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $graphSecretSaved = app(MailSettingsService::class)->current()['graph_secret_saved'];

        return [
            'mailer' => ['required', Rule::in([MailSettingsService::MailerSmtp, MailSettingsService::MailerLog, MailSettingsService::MailerGraph])],
            'host' => ['nullable', 'required_if:mailer,smtp', 'string', 'max:255'],
            'port' => ['nullable', 'required_if:mailer,smtp', 'integer', 'between:1,65535'],
            'encryption' => ['nullable', 'required_if:mailer,smtp', Rule::in(['none', 'tls', 'ssl'])],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'from_address' => ['required', 'email:rfc', 'max:255'],
            'from_name' => ['nullable', 'string', 'max:120'],
            'graph_tenant_id' => ['nullable', 'required_if:mailer,graph', 'string', 'max:255', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'graph_client_id' => ['nullable', 'required_if:mailer,graph', 'uuid'],
            'graph_client_secret' => [
                'nullable',
                Rule::requiredIf(fn (): bool => $this->input('mailer') === MailSettingsService::MailerGraph && ! $graphSecretSaved),
                'string',
                'max:255',
            ],
        ];
    }

    /** @return array<string, ?string> */
    public function settingValues(): array
    {
        $validated = $this->validated();

        return [
            PlatformSettingsService::MailMailer => $validated['mailer'],
            PlatformSettingsService::MailHost => $validated['host'] ?? null,
            PlatformSettingsService::MailPort => isset($validated['port']) ? (string) $validated['port'] : null,
            PlatformSettingsService::MailEncryption => $validated['encryption'] ?? 'none',
            PlatformSettingsService::MailUsername => $validated['username'] ?? null,
            PlatformSettingsService::MailPassword => $validated['password'] ?? null,
            PlatformSettingsService::MailFromAddress => $validated['from_address'],
            PlatformSettingsService::MailFromName => $validated['from_name'] ?? null,
            PlatformSettingsService::MailGraphTenantId => $validated['graph_tenant_id'] ?? null,
            PlatformSettingsService::MailGraphClientId => $validated['graph_client_id'] ?? null,
            PlatformSettingsService::MailGraphClientSecret => $validated['graph_client_secret'] ?? null,
        ];
    }
}
