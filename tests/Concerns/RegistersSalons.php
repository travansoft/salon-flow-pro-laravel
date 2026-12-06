<?php

namespace Tests\Concerns;

use App\Models\MainDomain;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PlanSeeder;

trait RegistersSalons
{
    protected function setUpRegistration(bool $seedPermissions = true): void
    {
        MainDomain::factory()->create(['domain' => 'salonflow.test']);

        $this->seed(PlanSeeder::class);

        if ($seedPermissions) {
            $this->seed(PermissionSeeder::class);
        }
    }

    protected function mainUrl(string $uri): string
    {
        return 'http://salonflow.test'.$uri;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function registrationPayload(array $overrides = []): array
    {
        return array_merge([
            'salon_name' => 'Glow Studio',
            'owner_name' => 'Asha Nair',
            'email' => 'asha@example.com',
            'phone' => '9876543210',
            'username' => 'asha',
            'password' => 'secret-pass-1',
            'password_confirmation' => 'secret-pass-1',
            'website' => '',
        ], $overrides);
    }
}
