<?php

namespace Database\Factories;

use App\Models\AccountEmailChange;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AccountEmailChange> */
class AccountEmailChangeFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'tenant_id' => fn (array $attributes): int => User::query()->findOrFail($attributes['user_id'])->tenant_id,
            'platform_admin_name' => fake()->name(),
            'old_email' => fake()->safeEmail(),
            'new_email' => fake()->unique()->safeEmail(),
            'checked_phone' => fake()->numerify('##########'),
            'second_check_type' => 'gstin',
            'second_check_value' => fake()->numerify('##AAAAA####A#Z#'),
            'note' => fake()->sentence(),
        ];
    }
}
