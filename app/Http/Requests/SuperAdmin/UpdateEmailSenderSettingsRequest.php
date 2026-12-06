<?php

namespace App\Http\Requests\SuperAdmin;

use App\Services\MailSettingsService;
use App\Services\PlatformSettingsService;
use App\Services\SuperAdmin\EmailSettingsService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmailSenderSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'mailer' => [
                'required',
                Rule::in([MailSettingsService::MailerSmtp, MailSettingsService::MailerGraph, MailSettingsService::MailerLog]),
                function (string $attribute, mixed $value, Closure $fail): void {
                    $reason = app(EmailSettingsService::class)->unconfiguredReason((string) $value);

                    if ($reason !== null) {
                        $fail($reason);
                    }
                },
            ],
            'from_address' => ['required', 'email:rfc', 'max:255'],
            'from_name' => ['nullable', 'string', 'max:120'],
        ];
    }

    /** @return array<string, ?string> */
    public function settingValues(): array
    {
        $validated = $this->validated();

        return [
            PlatformSettingsService::MailMailer => $validated['mailer'],
            PlatformSettingsService::MailFromAddress => $validated['from_address'],
            PlatformSettingsService::MailFromName => $validated['from_name'] ?? null,
        ];
    }
}
