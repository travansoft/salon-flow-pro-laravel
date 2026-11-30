<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'price_monthly' => fake()->randomElement([499, 999, 1999]),
            'price_yearly' => null,
            'extra_branch_price' => null,
            'max_users' => 5,
            'max_branches' => 1,
            'features' => ['billing', 'appointments'],
            'is_active' => true,
            'is_featured' => false,
            'sort_order' => 0,
        ];
    }
}
