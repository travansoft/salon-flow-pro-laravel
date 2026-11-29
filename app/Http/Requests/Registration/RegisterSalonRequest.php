<?php

namespace App\Http\Requests\Registration;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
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
            'username.regex' => 'Username may contain letters, numbers, dots, dashes and underscores only.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    public function isBot(): bool
    {
        return filled($this->input('website'));
    }

    /**
     * @return array{salon_name: string, owner_name: string, email: string, phone: string, username: string, password: string}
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
        ];
    }
}
