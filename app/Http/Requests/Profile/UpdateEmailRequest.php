<?php

namespace App\Http\Requests\Profile;

use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Repositories\Contracts\TenantUserRepositoryInterface;
use App\Services\TenantContext;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:rfc', 'max:255', $this->unusedAddress(...)],
            'current_password' => ['required', 'string', 'current_password'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    private function unusedAddress(string $attribute, mixed $value, Closure $fail): void
    {
        $tenant = app(TenantContext::class)->get();

        if (app(TenantUserRepositoryInterface::class)->emailTakenByAnother($tenant, $value, $this->user()->id)) {
            $fail('Another user of your salon already has this email.');

            return;
        }

        if ($this->user()->hasRole('Owner') && app(TenantRepositoryInterface::class)->ownerEmailTaken($value, $tenant->id)) {
            $fail('Another salon is registered with this email.');
        }
    }
}
