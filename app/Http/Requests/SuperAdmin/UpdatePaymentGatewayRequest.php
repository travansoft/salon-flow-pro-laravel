<?php

namespace App\Http\Requests\SuperAdmin;

use App\Services\Payments\PaymentGatewayManager;
use App\Services\SuperAdmin\PaymentGatewaySettingsService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentGatewayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $rules = ['mode' => ['required', Rule::in(PaymentGatewaySettingsService::Modes)]];

        $manager = app(PaymentGatewayManager::class);
        $code = (string) $this->route('gateway');

        abort_unless($manager->supports($code), 404);

        $driver = $manager->driver($code);

        foreach ($driver->credentialFields() as $field) {
            $rules[$field['key']] = match (true) {
                $field['key'] === 'base_url' => ['nullable', 'url:https', 'max:255'],
                $field['secret'] => ['nullable', 'string', 'max:255'],
                $field['required'] => ['required', 'string', 'max:255'],
                default => ['nullable', 'string', 'max:255'],
            };
        }

        return $rules;
    }
}
