<?php

namespace Tests\Integration\SuperAdmin;

use App\Models\Plan;
use App\Models\PlatformAdmin;
use App\Models\SuperAdminActivityLog;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class SubscriptionManagementTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    private PlatformAdmin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
        $this->admin = PlatformAdmin::factory()->create(['name' => 'Root Admin']);
    }

    public function test_extending_a_trial_writes_an_event_and_an_activity_log(): void
    {
        $tenant = Tenant::factory()->create(['name' => 'Glow', 'subscription_status' => 'trialing', 'trial_ends_at' => now()->addDays(2)]);

        $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/extend", ['days' => 7, 'reason' => 'Onboarding help']);

        $this->assertDatabaseHas('subscription_events', [
            'tenant_id' => $tenant->id,
            'type' => 'trial_extended',
            'days' => 7,
            'reason' => 'Onboarding help',
            'platform_admin_id' => $this->admin->id,
        ]);
        $this->assertDatabaseHas('super_admin_activity_logs', [
            'action' => 'tenant.validity_extended',
            'platform_admin_id' => $this->admin->id,
            'subject_id' => $tenant->id,
        ]);
    }

    public function test_offline_payment_writes_payment_event_and_activity_rows(): void
    {
        $tenant = Tenant::factory()->create(['subscription_status' => 'trialing', 'trial_ends_at' => now()->addDay()]);

        $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/payment", ['amount' => 1500, 'method' => 'upi', 'reference' => 'UTR1', 'months' => 2]);

        $this->assertDatabaseHas('subscription_payments', ['tenant_id' => $tenant->id, 'amount' => 1500, 'recorded_by' => $this->admin->id]);
        $this->assertDatabaseHas('subscription_events', ['tenant_id' => $tenant->id, 'type' => 'payment']);
        $this->assertDatabaseHas('super_admin_activity_logs', ['action' => 'tenant.payment_recorded', 'subject_id' => $tenant->id]);
        $this->assertSame('active', $tenant->refresh()->subscription_status->value);
    }

    public function test_plan_change_writes_old_and_new_values_to_event_and_log(): void
    {
        $old = Plan::factory()->create(['name' => 'Starter']);
        $new = Plan::factory()->create(['name' => 'Pro']);
        $tenant = Tenant::factory()->create(['plan_id' => $old->id]);

        $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/plan", ['plan_id' => $new->id, 'custom_price' => 800]);

        $event = $tenant->fresh()->plan_id;
        $this->assertSame($new->id, $event);
        $this->assertDatabaseHas('subscription_events', ['tenant_id' => $tenant->id, 'type' => 'plan_changed', 'reason' => 'Plan Starter -> Pro, custom price none -> 800']);
        $this->assertDatabaseHas('super_admin_activity_logs', ['action' => 'tenant.plan_changed']);
    }

    public function test_plan_price_change_is_logged_with_old_and_new_values(): void
    {
        $plan = Plan::factory()->create(['slug' => 'growth', 'price_monthly' => 999]);

        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin("/plans/{$plan->id}", [
            'name' => $plan->name,
            'slug' => 'growth',
            'price_monthly' => 1099,
            'max_users' => $plan->max_users,
            'max_branches' => $plan->max_branches,
        ]);

        $log = SuperAdminActivityLog::where('action', 'plan.updated')->firstOrFail();
        $this->assertStringContainsString('price_monthly 999 -> 1099', $log->description);
    }

    public function test_settings_change_is_written_to_the_activity_log(): void
    {
        Plan::factory()->create(['slug' => 'growth']);

        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/subscription-settings', ['trial_days' => 21, 'trial_plan_slug' => 'growth', 'launch_offer_enabled' => 0, 'launch_offer_days' => 90, 'launch_offer_limit' => 10]);

        $log = SuperAdminActivityLog::where('action', 'subscription_settings.updated')->firstOrFail();
        $this->assertStringContainsString('trial_days 30 -> 21', $log->description);
    }
}
