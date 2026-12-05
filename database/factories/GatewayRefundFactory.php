<?php

namespace Database\Factories;

use App\Enums\GatewayRefundStatus;
use App\Models\GatewayRefund;
use App\Models\GatewayTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GatewayRefund>
 */
class GatewayRefundFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tenant_id' => fn (array $attributes): int => GatewayTransaction::query()->findOrFail($attributes['gateway_transaction_id'])->tenant_id,
            'gateway_transaction_id' => GatewayTransaction::factory()->successful(),
            'ref_id' => 'RF'.fake()->unique()->numerify('##########'),
            'amount' => 100,
            'status' => GatewayRefundStatus::Pending,
            'reason' => 'Customer request',
        ];
    }
}
