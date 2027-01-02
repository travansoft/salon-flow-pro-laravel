<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTenantUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $tenant = $this->route('tenant');
        $user = $this->route('tenantUser');

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->where('tenant_id', $tenant->id)->ignore($user)],
            // An owner's email changes only through the checked support page.
            'email' => $user->hasRole('Owner')
                ? ['nullable', Rule::in([$user->email])]
                : ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->where('tenant_id', $tenant->id)->ignore($user)],
            'password' => ['nullable', 'string', 'min:4'],
            'roles' => ['sometimes', 'array'],
            'roles.*' => [
                'string',
                Rule::exists('roles', 'name')->where(fn ($query) => $query->where(fn ($query) => $query->whereNull('tenant_id')->orWhere('tenant_id', $tenant->id))),
            ],
            'branch_ids' => ['required', 'array', 'min:1'],
            'branch_ids.*' => [
                'integer',
                Rule::exists('branches', 'id')->where('tenant_id', $tenant->id)->whereNull('deleted_at'),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.in' => 'Use "Change owner email" to change an owner\'s email.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $user = $this->route('tenantUser');

        if (! $this->has('email') && $user->hasRole('Owner')) {
            $this->merge(['email' => $user->email]);
        }
    }
}
