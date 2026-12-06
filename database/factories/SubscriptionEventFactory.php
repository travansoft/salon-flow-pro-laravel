<?php

namespace Database\Factories;

use App\Models\SubscriptionEvent;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionEvent>
 */
class SubscriptionEventFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'type' => 'extended_free',
            'days' => 7,
            'reason' => fake()->sentence(),
        ];
    }
}
