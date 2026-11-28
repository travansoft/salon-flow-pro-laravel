<?php

namespace Tests\Concerns;

use App\Models\User;
use Database\Seeders\PermissionSeeder;

trait SetsUpApiAdminUsers
{
    protected User $owner;

    protected function bootAdminApi(): void
    {
        $this->setUpTenant();
        $this->setUpBranch();
        $this->seed(PermissionSeeder::class);

        $this->owner = $this->makeUserWithRole('Owner', 'owner1');

        $this->withHeader('X-Branch-Id', (string) $this->branch->id);
    }

    protected function makeUserWithRole(string $role, string $username): User
    {
        $user = User::factory()->for($this->tenant)->create(['username' => $username]);
        $user->assignRole($role);
        $this->assignToBranch($user);

        return $user;
    }
}
