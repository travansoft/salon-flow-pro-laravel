<?php

namespace Database\Factories;

use App\Models\MembershipPlan;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipPlan>
 */
class MembershipPlanFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'name' => fake()->unique()->word().' membership',
            'fee' => 1000,
            'duration_years' => 1,
            'discount_percent' => 10,
            'applies_to_products' => false,
            'stackable' => false,
            'active' => true,
        ];
    }
}
