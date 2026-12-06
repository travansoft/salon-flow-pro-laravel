<?php

namespace Tests\Regression\Services;

use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class TenantUrlKeepsQueryStringFixTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    public function test_query_parameters_are_no_longer_dropped_from_tenant_urls(): void
    {
        $this->setUpTenant();
        $this->setUpBranch();
        $this->seed(PermissionSeeder::class);
        $this->seed(PlanSeeder::class);
        $owner = User::factory()->for($this->tenant)->create();
        $owner->assignRole('Owner');
        $this->assignToBranch($owner);

        $response = $this->actingAs($owner)->getFromTenant('/subscription/plans');

        $response->assertSee('/subscription/plans?plan=starter&amp;period=monthly', false);
    }
}
