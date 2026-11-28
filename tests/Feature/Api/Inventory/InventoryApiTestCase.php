<?php

namespace Tests\Feature\Api\Inventory;

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\MakesApiRequests;
use Tests\TestCase;

abstract class InventoryApiTestCase extends TestCase
{
    use ActsAsTenant, MakesApiRequests, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
        $this->branch = Branch::defaultForTenant($this->tenant->id);
        $this->seed(PermissionSeeder::class);
    }

    protected function apiUser(string $role = 'Owner'): User
    {
        $user = User::factory()->for($this->tenant)->create();
        $user->assignRole($role);
        $this->assignToBranch($user);

        return $user;
    }
}
