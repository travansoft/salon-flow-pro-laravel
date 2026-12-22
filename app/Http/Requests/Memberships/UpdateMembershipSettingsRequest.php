<?php

namespace App\Http\Requests\Memberships;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMembershipSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'membership_expiry_alert_days' => ['required', 'integer', 'min:1', 'max:365'],
        ];
    }
}
