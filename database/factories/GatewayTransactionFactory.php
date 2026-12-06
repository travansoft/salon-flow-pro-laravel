<?php

namespace Database\Factories;

use App\Enums\GatewayTransactionStatus;
use App\Models\GatewayTransaction;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GatewayTransaction>
 */
class GatewayTransactionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'gateway' => 'paytm',
            'order_id' => 'SFP'.fake()->unique()->numerify('##########'),
            'status' => GatewayTransactionStatus::Initiated,
            'period' => 'monthly',
            'months' => 1,
            'amount' => 1180,
            'gst_amount' => 180,
            'refunded_amount' => 0,
            'currency' => 'INR',
        ];
    }

    public function successful(): static
    {
        return $this->state(fn (): array => [
            'status' => GatewayTransactionStatus::Success,
            'gateway_txn_id' => fake()->numerify('2026################'),
            'bank_txn_id' => fake()->numerify('############'),
            'payment_mode' => 'UPI',
            'response_code' => '01',
            'response_message' => 'Txn Success',
            'paid_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state([
            'status' => GatewayTransactionStatus::Failed,
            'response_code' => '227',
            'response_message' => 'Payment failed',
        ]);
    }

    public function pending(): static
    {
        return $this->state(['status' => GatewayTransactionStatus::Pending]);
    }
}
