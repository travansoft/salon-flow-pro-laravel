<?php

namespace Tests\Concerns;

use App\Models\Client;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\User;
use Database\Seeders\PermissionSeeder;

/** Requires ActsAsTenant and MakesApiRequests. */
trait SetsUpBillingApi
{
    protected function setUpBillingApi(): void
    {
        $this->setUpTenant();
        $this->setUpBranch();
        $this->seed(PermissionSeeder::class);
        $this->withHeader('X-Branch-Id', (string) $this->branch->id);
    }

    protected function userWithRole(string $role): User
    {
        $user = User::factory()->for($this->tenant)->create();
        $user->assignRole($role);
        $this->assignToBranch($user);

        return $user;
    }

    /** @return array{0: Service, 1: StaffProfile} */
    protected function serviceWithStaff(float $price = 500): array
    {
        $service = Service::factory()->create(['tenant_id' => $this->tenant->id, 'branch_id' => $this->branch->id, 'price' => $price, 'restrict_staff' => true]);
        $staff = StaffProfile::factory()->create(['tenant_id' => $this->tenant->id]);
        $service->staff()->attach($staff->id);

        return [$service, $staff];
    }

    protected function client(): Client
    {
        return Client::factory()->create(['tenant_id' => $this->tenant->id]);
    }
}
