<?php

namespace Tests\Feature\Dashboard;

use App\Models\Service;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\CreatesIncentiveBills;
use Tests\Concerns\CreatesSplitRevenueBills;
use Tests\TestCase;

class DashboardRevenueSplitTest extends TestCase
{
    use ActsAsTenant, CreatesIncentiveBills, CreatesSplitRevenueBills, RefreshDatabase;

    public function test_dashboard_shows_service_and_product_revenue(): void
    {
        $this->setUpTenant();
        $this->seed(PermissionSeeder::class);
        $this->useTenantAndBranchContext();
        $owner = User::factory()->for($this->tenant)->create();
        $owner->assignRole('Owner');
        $this->assignToBranch($owner);
        $this->lineOnBill(Service::factory()->create(['tenant_id' => $this->tenant->id]), '1500');
        $this->lineOnBill(Service::factory()->product()->create(['tenant_id' => $this->tenant->id]), '400');

        $response = $this->actingAs($owner)->getFromTenant('/dashboard');

        $response->assertOk();
        $response->assertSee('Services');
        $response->assertSee('1,500.00');
        $response->assertSee('Products');
        $response->assertSee('400.00');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->setUpTenant();

        $this->getFromTenant('/dashboard')->assertRedirect('/login');
    }
}
