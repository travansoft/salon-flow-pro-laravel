<?php

namespace App\Http\Requests\SuperAdmin;

use App\Rules\NotReservedSubdomain;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTenantRequest extends FormRequest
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
            'slug' => ['required', 'string', 'regex:/^[a-z0-9]{3,30}$/', 'unique:tenants,slug', new NotReservedSubdomain],
            'subdomain' => ['required', 'string', 'regex:/^[a-z0-9]{3,30}$/', 'unique:tenants,subdomain', new NotReservedSubdomain],
            'custom_domain' => ['nullable', 'string', 'max:255', 'unique:tenants,custom_domain'],
            'is_active' => ['sometimes', 'boolean'],
            'plan_id' => ['nullable', 'integer', 'exists:plans,id'],
            'max_users' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'max_branches' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'print_logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,svg', 'max:500'],
            'ui_logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,svg', 'max:500'],
        ];
    }
}
