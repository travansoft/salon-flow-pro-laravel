<?php

namespace App\Http\Requests\SuperAdmin;

use App\Models\PlatformAdmin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlatformAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'unique:platform_admins,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:platform_admins,email'],
            'password' => ['required', 'string', 'min:4'],
            'role' => ['sometimes', 'required', Rule::in(array_keys(PlatformAdmin::RoleLabels))],
        ];
    }
}
