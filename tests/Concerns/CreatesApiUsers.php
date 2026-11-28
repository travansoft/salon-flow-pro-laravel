<?php

namespace Tests\Concerns;

use App\Models\User;
use App\Services\BranchContext;
use App\Services\TenantContext;
use Database\Seeders\PermissionSeeder;

/** Requires ActsAsTenant. */
trait CreatesApiUsers
{
    protected function setUpApiTenant(): void
    {
        $this->setUpTenant();
        $this->setUpBranch();
        $this->seed(PermissionSeeder::class);

        app(TenantContext::class)->set($this->tenant);
        app(BranchContext::class)->set($this->branch);
        $this->withHeader('X-Branch-Id', (string) $this->branch->id);
    }

    protected function userWithRole(string $role): User
    {
        $user = User::factory()->for($this->tenant)->create();
        $user->assignRole($role);
        $this->assignToBranch($user);

        return $user;
    }
}
