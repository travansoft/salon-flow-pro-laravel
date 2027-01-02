<?php

namespace App\Http\Requests\SuperAdmin;

use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Repositories\Contracts\TenantUserRepositoryInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ChangeOwnerEmailRequest extends FormRequest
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
            'phone_checked' => ['accepted'],
            'second_check_type' => ['required', 'string', 'in:payment_reference,gstin'],
            'second_check_value' => ['required', 'string', 'max:100'],
            'note' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone_checked.accepted' => 'Call the salon phone on record before changing the email.',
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
        $tenant = $this->route('tenant');
        $owner = $this->route('tenantUser');

        if (mb_strtolower((string) $owner->email) === $value) {
            $fail('This is already the owner\'s email.');

            return;
        }

        if (app(TenantUserRepositoryInterface::class)->emailTakenByAnother($tenant, $value, $owner->id)) {
            $fail('Another user of this salon already has this email.');

            return;
        }

        if (app(TenantRepositoryInterface::class)->ownerEmailTaken($value, $tenant->id)) {
            $fail('Another salon is registered with this email.');
        }
    }
}
