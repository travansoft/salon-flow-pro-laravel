<?php

namespace App\Http\Requests\SuperAdmin;

use App\Services\AdminNotificationService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;

class UpdateNotificationEmailsRequest extends FormRequest
{
    private const MaxRecipients = 20;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'emails' => [
                'nullable',
                'string',
                'max:2000',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $emails = AdminNotificationService::parse((string) $value);

                    if (count($emails) > self::MaxRecipients) {
                        $fail('You can add at most '.self::MaxRecipients.' email addresses.');

                        return;
                    }

                    foreach ($emails as $email) {
                        if (Validator::make(['email' => $email], ['email' => ['email:rfc']])->fails()) {
                            $fail("\"{$email}\" is not a valid email address.");

                            return;
                        }
                    }
                },
            ],
        ];
    }

    /** @return array<int, string> */
    public function emailList(): array
    {
        return AdminNotificationService::parse($this->validated('emails'));
    }
}
