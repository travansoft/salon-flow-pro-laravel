<?php

namespace App\Http\Requests\Registration;

use App\Rules\NotReservedSubdomain;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterSalonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'salon_name' => ['required', 'string', 'min:2', 'max:120'],
            'owner_name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:tenants,owner_email'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'username' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/'],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
            'salon_id' => ['nullable', 'string', 'regex:/^[a-z0-9]{3,30}$/', 'unique:tenants,slug', 'unique:tenants,subdomain', new NotReservedSubdomain],
            'plan_slug' => ['nullable', 'string', Rule::exists('plans', 'slug')->where('is_active', true)],
            'pay_now' => ['nullable', 'boolean'],
            'billing_period' => ['nullable', 'string', 'in:monthly,yearly'],
            'website' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'A salon is already registered with this email.',
            'phone.regex' => 'Enter a valid phone number.',
            'salon_id.regex' => 'Salon ID must be 3 to 30 lowercase letters and numbers only.',
            'salon_id.unique' => 'This Salon ID is already taken.',
            'plan_slug.exists' => 'Choose one of the available plans.',
            'username.regex' => 'Username may contain letters, numbers, dots, dashes and underscores only.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }

        if (is_string($this->input('salon_id'))) {
            $this->merge(['salon_id' => mb_strtolower(trim($this->input('salon_id')))]);
        }
    }

    public function billingPeriod(): string
    {
        return $this->input('billing_period') === 'yearly' ? 'yearly' : 'monthly';
    }

    public function isBot(): bool
    {
        return filled($this->input('website'));
    }

    /**
     * @return array{salon_name: string, owner_name: string, email: string, phone: string, username: string, password: string, plan_slug: ?string, pay_now: bool, salon_id: ?string, billing_period: string}
     */
    public function salonData(): array
    {
        $data = $this->validated();

        return [
            'salon_name' => trim($data['salon_name']),
            'owner_name' => trim($data['owner_name']),
            'email' => mb_strtolower(trim($data['email'])),
            'phone' => trim($data['phone']),
            'username' => $data['username'],
            'password' => $data['password'],
            'plan_slug' => filled($data['plan_slug'] ?? null) ? $data['plan_slug'] : null,
            'pay_now' => $this->boolean('pay_now'),
            'salon_id' => filled($data['salon_id'] ?? null) ? $data['salon_id'] : null,
            'billing_period' => $this->billingPeriod(),
        ];
    }
}
