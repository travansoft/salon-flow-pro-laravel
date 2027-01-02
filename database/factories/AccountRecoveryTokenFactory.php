<?php

namespace Database\Factories;

use App\Models\AccountRecoveryToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<AccountRecoveryToken> */
class AccountRecoveryTokenFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'tenant_id' => fn (array $attributes): int => User::query()->findOrFail($attributes['user_id'])->tenant_id,
            'token_hash' => hash('sha256', Str::random(64)),
            'password_fingerprint' => hash('sha256', Str::random(20)),
            'expires_at' => now()->addHour(),
        ];
    }
}
