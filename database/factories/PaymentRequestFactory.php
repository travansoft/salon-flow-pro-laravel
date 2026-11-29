<?php

namespace Database\Factories;

use App\Models\PaymentRequest;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentRequest>
 */
class PaymentRequestFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'amount' => 999,
            'mode' => fake()->randomElement(['upi', 'neft', 'imps', 'rtgs']),
            'utr' => fake()->unique()->numerify('############'),
            'paid_on' => now()->toDateString(),
            'months' => 1,
            'status' => 'pending',
        ];
    }

    public function approved(): static
    {
        return $this->state(['status' => 'approved', 'reviewed_at' => now()]);
    }

    public function rejected(): static
    {
        return $this->state(['status' => 'rejected', 'reject_reason' => 'UTR not found', 'reviewed_at' => now()]);
    }
}
