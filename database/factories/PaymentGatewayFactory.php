<?php

namespace Database\Factories;

use App\Models\PaymentGateway;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentGateway>
 */
class PaymentGatewayFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'code' => 'paytm',
            'name' => 'Paytm',
            'is_enabled' => false,
            'mode' => 'test',
            'credentials' => null,
        ];
    }

    public function paytm(bool $enabled = true): static
    {
        return $this->state([
            'code' => 'paytm',
            'name' => 'Paytm',
            'is_enabled' => $enabled,
            'credentials' => [
                'merchant_id' => 'TESTMID0000000000001',
                'merchant_key' => 'TestKey123456789',
                'website' => 'WEBSTAGING',
            ],
        ]);
    }
}
