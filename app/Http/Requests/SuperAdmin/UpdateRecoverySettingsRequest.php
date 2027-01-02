<?php

namespace App\Http\Requests\SuperAdmin;

use App\Services\RecoverySettingsService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRecoverySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $rules = [
            RecoverySettingsService::LinkMinutes => ['required', 'integer', 'min:5', 'max:1440'],
            RecoverySettingsService::EmailLimit => ['required', 'integer', 'min:1', 'max:100'],
            RecoverySettingsService::IpLimit => ['required', 'integer', 'min:1', 'max:1000'],
            RecoverySettingsService::LoginLimit => ['required', 'integer', 'min:3', 'max:100'],
        ];

        foreach (array_keys(RecoverySettingsService::Defaults) as $key) {
            if (str_ends_with($key, '_subject')) {
                $rules[$key] = ['required', 'string', 'max:150'];
            }

            if (str_ends_with($key, '_intro')) {
                $rules[$key] = ['required', 'string', 'max:1000'];
            }
        }

        return $rules;
    }
}
