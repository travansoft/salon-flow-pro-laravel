<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\Plan;
use App\Models\PlatformAdmin;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class TenantSubscriptionTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    private PlatformAdmin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
        $this->admin = PlatformAdmin::factory()->create();
    }

    private function trialTenant(int $daysLeft = 5): Tenant
    {
        return Tenant::factory()->create([
            'subscription_status' => 'trialing',
            'trial_ends_at' => now()->addDays($daysLeft),
        ]);
    }

    private function lockedTenant(): Tenant
    {
        return Tenant::factory()->create([
            'subscription_status' => 'locked',
            'trial_ends_at' => now()->subDays(20),
        ]);
    }

    public function test_tenant_show_page_displays_the_subscription_card(): void
    {
        $tenant = $this->trialTenant();

        $response = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin("/tenants/{$tenant->id}");

        $response->assertOk()->assertSee('Extend validity')->assertSee('Record offline payment')->assertSee('Free trial');
    }

    public function test_tenant_list_shows_subscription_status_and_filters_by_it(): void
    {
        $this->trialTenant();
        $locked = $this->lockedTenant();

        $response = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/tenants?subscription=locked');

        $response->assertOk()->assertViewHas('tenants', fn ($tenants) => $tenants->count() === 1 && $tenants->first()->is($locked));
    }

    public function test_tenant_list_expiring_filter_returns_only_tenants_ending_within_seven_days(): void
    {
        $soon = $this->trialTenant(3);
        $this->trialTenant(30);
        Tenant::factory()->create(['subscription_status' => 'active', 'subscription_ends_at' => now()->addDays(2)]);

        $response = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/tenants?subscription=expiring');

        $response->assertViewHas('tenants', fn ($tenants) => $tenants->count() === 2 && $tenants->contains($soon));
    }

    public function test_extend_by_days_adds_days_to_a_running_trial(): void
    {
        $tenant = $this->trialTenant(5);
        $expected = $tenant->trial_ends_at->copy()->addDays(14);

        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/extend", ['days' => 14, 'reason' => 'Goodwill']);

        $response->assertRedirect();
        $this->assertSame($expected->toDateString(), $tenant->refresh()->trial_ends_at->toDateString());
    }

    public function test_extend_requires_a_reason_and_positive_days(): void
    {
        $tenant = $this->trialTenant();

        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/extend", ['days' => 0]);

        $response->assertSessionHasErrors(['days', 'reason']);
    }

    public function test_extending_a_locked_tenant_unlocks_it(): void
    {
        $tenant = $this->lockedTenant();

        $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/extend", ['days' => 30, 'reason' => 'Payment pending']);

        $tenant->refresh();
        $this->assertSame('trialing', $tenant->subscription_status->value);
        $this->assertTrue($tenant->trial_ends_at->isFuture());
    }

    public function test_set_valid_until_sets_an_exact_date(): void
    {
        $tenant = Tenant::factory()->create(['subscription_status' => 'active', 'subscription_ends_at' => now()->addDays(3)]);
        $date = now()->addDays(60)->toDateString();

        $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/valid-until", ['valid_until' => $date, 'reason' => 'Annual deal']);

        $this->assertSame($date, $tenant->refresh()->subscription_ends_at->toDateString());
    }

    public function test_set_valid_until_rejects_past_dates(): void
    {
        $tenant = $this->trialTenant();

        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/valid-until", ['valid_until' => now()->subDay()->toDateString(), 'reason' => 'x']);

        $response->assertSessionHasErrors('valid_until');
    }

    public function test_change_plan_and_custom_price(): void
    {
        $tenant = $this->trialTenant();
        $plan = Plan::factory()->create();

        $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/plan", ['plan_id' => $plan->id, 'custom_price' => '750']);

        $tenant->refresh();
        $this->assertSame($plan->id, $tenant->plan_id);
        $this->assertSame('750.00', $tenant->custom_price);
    }

    public function test_custom_price_can_be_cleared(): void
    {
        $tenant = Tenant::factory()->create(['custom_price' => 600]);

        $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/plan", ['plan_id' => '', 'custom_price' => '']);

        $tenant->refresh();
        $this->assertNull($tenant->custom_price);
        $this->assertNull($tenant->plan_id);
    }

    public function test_change_plan_rejects_unknown_plan(): void
    {
        $tenant = $this->trialTenant();

        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/plan", ['plan_id' => 9999]);

        $response->assertSessionHasErrors('plan_id');
    }

    public function test_lock_and_unlock_a_tenant(): void
    {
        $tenant = $this->trialTenant();

        $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/lock", ['reason' => 'Abuse']);
        $this->assertSame('locked', $tenant->refresh()->subscription_status->value);

        $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/unlock", ['reason' => 'Resolved']);
        $this->assertSame('trialing', $tenant->refresh()->subscription_status->value);
    }

    public function test_locking_requires_a_reason(): void
    {
        $tenant = $this->trialTenant();

        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/lock", []);

        $response->assertSessionHasErrors('reason');
    }

    public function test_locking_an_already_locked_tenant_is_refused(): void
    {
        $tenant = $this->lockedTenant();

        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/lock", ['reason' => 'again']);

        $response->assertSessionHasErrors('subscription');
    }

    public function test_unlocking_a_tenant_that_is_not_locked_is_refused(): void
    {
        $tenant = $this->trialTenant();

        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/unlock", ['reason' => 'x']);

        $response->assertSessionHasErrors('subscription');
    }

    public function test_record_offline_payment_activates_the_tenant(): void
    {
        $tenant = $this->lockedTenant();

        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/payment", [
            'amount' => 999,
            'method' => 'cash',
            'reference' => 'RCPT-1',
            'months' => 3,
            'notes' => 'Paid at office',
        ]);

        $response->assertRedirect();
        $tenant->refresh();
        $this->assertSame('active', $tenant->subscription_status->value);
        $this->assertTrue($tenant->subscription_ends_at->isAfter(now()->addDays(85)));
        $this->assertDatabaseHas('subscription_payments', ['tenant_id' => $tenant->id, 'method' => 'cash', 'reference' => 'RCPT-1']);
    }

    public function test_offline_payment_validates_input(): void
    {
        $tenant = $this->trialTenant();

        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/payment", ['amount' => 0, 'method' => 'barter', 'months' => 0]);

        $response->assertSessionHasErrors(['amount', 'method', 'months']);
    }

    public function test_creating_a_tenant_can_set_a_plan_and_defaults_to_active(): void
    {
        $plan = Plan::factory()->create();

        $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin('/tenants', ['name' => 'Plan Salon', 'slug' => 'plan-salon', 'subdomain' => 'plan-salon', 'plan_id' => $plan->id]);

        $this->assertDatabaseHas('tenants', ['slug' => 'plan-salon', 'plan_id' => $plan->id, 'subscription_status' => 'active']);
    }

    public function test_guest_is_redirected_to_login_for_every_subscription_action(): void
    {
        $tenant = $this->trialTenant();

        foreach (['extend', 'valid-until', 'plan', 'lock', 'unlock', 'payment'] as $action) {
            $this->postToSuperAdmin("/tenants/{$tenant->id}/subscription/{$action}", ['reason' => 'x'])->assertRedirect($this->superAdminUrl('/login'));
        }

        $this->assertSame('trialing', $tenant->refresh()->subscription_status->value);
    }

    public function test_subscription_actions_are_not_available_on_a_tenant_domain(): void
    {
        $tenant = $this->trialTenant();

        $response = $this->actingAs($this->admin, 'super_admin')->post("http://{$tenant->subdomain}.salonflow.test/tenants/{$tenant->id}/subscription/lock", ['reason' => 'x']);

        $this->assertNotSame('locked', $tenant->refresh()->subscription_status->value);
        $this->assertNotSame(200, $response->getStatusCode());
    }
}
