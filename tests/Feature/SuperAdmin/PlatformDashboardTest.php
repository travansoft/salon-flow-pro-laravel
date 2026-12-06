<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\Plan;
use App\Models\PlatformAdmin;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class PlatformDashboardTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
    }

    public function test_guest_is_redirected_to_super_admin_login(): void
    {
        $response = $this->getFromSuperAdmin('/');

        $response->assertRedirect($this->superAdminUrl('/login'));
    }

    public function test_guest_cannot_open_revenue_drill_down(): void
    {
        $response = $this->getFromSuperAdmin('/revenue');

        $response->assertRedirect($this->superAdminUrl('/login'));
    }

    public function test_dashboard_shows_mrr_revenue_and_signups(): void
    {
        $plan = Plan::factory()->create(['name' => 'Studio', 'price_monthly' => 1000]);
        $tenant = Tenant::factory()->create(['plan_id' => $plan->id, 'subscription_status' => 'active', 'name' => 'Glow Salon']);
        SubscriptionPayment::factory()->create(['tenant_id' => $tenant->id, 'plan_id' => $plan->id, 'amount' => 1000]);

        $response = $this->actingAs(PlatformAdmin::factory()->create(), 'super_admin')->getFromSuperAdmin('/');

        $response->assertOk()
            ->assertSee('MRR')
            ->assertSee('₹1,000')
            ->assertSee('Studio')
            ->assertSee('Glow Salon');
    }

    public function test_dashboard_accepts_each_period_and_rejects_unknown(): void
    {
        $admin = PlatformAdmin::factory()->create();

        foreach (['7d', '30d', '90d', '365d'] as $period) {
            $this->actingAs($admin, 'super_admin')->getFromSuperAdmin("/?period={$period}")->assertOk();
        }

        $this->actingAs($admin, 'super_admin')->getFromSuperAdmin('/?period=bogus')->assertSessionHasErrors('period');
    }

    public function test_dashboard_works_by_path_on_main_domain(): void
    {
        $response = $this->actingAs(PlatformAdmin::factory()->create(), 'super_admin')->get($this->superAdminByPathUrl(''));

        $response->assertOk();
    }

    public function test_revenue_drill_down_lists_only_requested_month_and_filters_by_plan(): void
    {
        $studio = Plan::factory()->create(['name' => 'Studio']);
        $basic = Plan::factory()->create(['name' => 'Basic']);
        $tenant = Tenant::factory()->create(['name' => 'Rose Spa']);
        $other = Tenant::factory()->create(['name' => 'Lotus Cuts']);
        $old = Tenant::factory()->create(['name' => 'Ancient Hair']);
        SubscriptionPayment::factory()->create(['tenant_id' => $tenant->id, 'plan_id' => $studio->id]);
        SubscriptionPayment::factory()->create(['tenant_id' => $other->id, 'plan_id' => $basic->id]);
        SubscriptionPayment::factory()->create(['tenant_id' => $old->id, 'plan_id' => $studio->id, 'created_at' => now()->subMonths(3)]);

        $response = $this->actingAs(PlatformAdmin::factory()->create(), 'super_admin')
            ->getFromSuperAdmin('/revenue?month='.now()->format('Y-m')."&plan={$studio->id}");

        $response->assertOk()
            ->assertSee('Rose Spa')
            ->assertDontSee('Lotus Cuts')
            ->assertDontSee('Ancient Hair');
    }

    public function test_revenue_drill_down_rejects_invalid_month(): void
    {
        $response = $this->actingAs(PlatformAdmin::factory()->create(), 'super_admin')->getFromSuperAdmin('/revenue?month=garbage');

        $response->assertSessionHasErrors('month');
    }

    public function test_tenants_list_honours_drill_down_filters(): void
    {
        $plan = Plan::factory()->create();
        $paid = Tenant::factory()->create(['name' => 'Paid Salon', 'plan_id' => $plan->id, 'signup_mode' => 'pay_now']);
        Tenant::factory()->create(['name' => 'Free Rider', 'signup_mode' => 'trial']);
        SubscriptionPayment::factory()->create(['tenant_id' => $paid->id]);

        $response = $this->actingAs(PlatformAdmin::factory()->create(), 'super_admin')
            ->getFromSuperAdmin("/tenants?paid=1&plan={$plan->id}&signup_mode=pay_now");

        $response->assertOk()->assertSee('Paid Salon')->assertDontSee('Free Rider');
    }
}
