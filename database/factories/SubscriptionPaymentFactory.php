<?php

namespace Database\Factories;

use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionPayment>
 */
class SubscriptionPaymentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'amount' => 999,
            'gst_amount' => 0,
            'method' => 'upi',
            'reference' => fake()->numerify('############'),
            'period_start' => now()->toDateString(),
            'period_end' => now()->addMonth()->toDateString(),
        ];
    }
}
