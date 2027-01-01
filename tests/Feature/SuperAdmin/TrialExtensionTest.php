<?php

namespace Tests\Feature\SuperAdmin;

use App\Enums\SubscriptionStatus;
use App\Models\PlatformAdmin;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Services\PlatformSettingsService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class TrialExtensionTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    private PlatformAdmin $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
        $this->operator = PlatformAdmin::factory()->create(['name' => 'Meera Ops', 'role' => PlatformAdmin::RoleOperations]);
    }

    private function trialTenant(int $daysLeft = 5): Tenant
    {
        return Tenant::factory()->create(['subscription_status' => SubscriptionStatus::Trialing, 'trial_ends_at' => now()->addDays($daysLeft)]);
    }

    public function test_operations_can_extend_a_trial_and_it_records_who_and_why(): void
    {
        $tenant = $this->trialTenant(5);
        $expected = $tenant->trial_ends_at->copy()->addDays(15)->toDateString();

        $this->actingAs($this->operator, 'super_admin')
            ->postToSuperAdmin("/trials/{$tenant->id}/extend", ['days' => 15, 'reason' => 'Owner was unwell'])
            ->assertRedirect($this->superAdminUrl("/trials/{$tenant->id}"));

        $this->assertSame($expected, $tenant->refresh()->trial_ends_at->toDateString());
        $this->assertDatabaseHas('subscription_events', ['tenant_id' => $tenant->id, 'type' => 'trial_extended', 'days' => 15, 'reason' => 'Owner was unwell', 'platform_admin_id' => $this->operator->id, 'actor_name' => 'Meera Ops']);
        $this->assertDatabaseHas('super_admin_activity_logs', ['platform_admin_id' => $this->operator->id, 'action' => 'tenant.validity_extended']);
        $this->getFromSuperAdmin("/trials/{$tenant->id}")->assertSee('Owner was unwell')->assertSee('Meera Ops');
    }

    public function test_operations_can_open_the_list_detail_and_form(): void
    {
        $tenant = $this->trialTenant();
        $this->actingAs($this->operator, 'super_admin');

        $this->getFromSuperAdmin('/trials')->assertOk()->assertSee($tenant->slug);
        $this->getFromSuperAdmin("/trials/{$tenant->id}")->assertOk()->assertSee('Extend trial')->assertDontSee('name="days"', false);
        $this->getFromSuperAdmin("/trials/{$tenant->id}/extend")->assertOk()->assertSee('name="reason"', false);
    }

    public function test_full_admin_can_use_the_trials_pages(): void
    {
        $this->actingAs(PlatformAdmin::factory()->create(), 'super_admin')->getFromSuperAdmin('/trials')->assertOk();
    }

    public function test_operations_still_cannot_open_tenant_management(): void
    {
        $tenant = $this->trialTenant();
        $this->actingAs($this->operator, 'super_admin');

        $this->getFromSuperAdmin("/tenants/{$tenant->id}")->assertForbidden();
        $this->postToSuperAdmin("/tenants/{$tenant->id}/subscription/extend", ['days' => 5, 'reason' => 'x'])->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $tenant = $this->trialTenant();

        $this->getFromSuperAdmin('/trials')->assertRedirect($this->superAdminUrl('/login'));
        $this->postToSuperAdmin("/trials/{$tenant->id}/extend", ['days' => 5, 'reason' => 'x'])->assertRedirect($this->superAdminUrl('/login'));
    }

    public function test_days_and_reason_are_required(): void
    {
        $tenant = $this->trialTenant();

        $this->actingAs($this->operator, 'super_admin')
            ->postToSuperAdmin("/trials/{$tenant->id}/extend", [])
            ->assertSessionHasErrors(['days', 'reason']);
    }

    public function test_an_expired_trial_can_be_reopened(): void
    {
        $tenant = $this->trialTenant(-3);
        app(SubscriptionService::class)->lockExpired();

        $this->actingAs($this->operator, 'super_admin')->postToSuperAdmin("/trials/{$tenant->id}/extend", ['days' => 7, 'reason' => 'Still evaluating']);

        $this->assertSame(SubscriptionStatus::Trialing, $tenant->refresh()->subscription_status);
        $this->assertSame(now()->addDays(7)->toDateString(), $tenant->trial_ends_at->toDateString());
    }

    public function test_a_salon_locked_by_an_admin_cannot_be_reopened(): void
    {
        $tenant = $this->trialTenant(-3);
        app(SubscriptionService::class)->lock($tenant, 'Abuse', PlatformAdmin::factory()->create());

        $this->actingAs($this->operator, 'super_admin')
            ->postToSuperAdmin("/trials/{$tenant->id}/extend", ['days' => 7, 'reason' => 'x'])
            ->assertSessionHasErrors('subscription');

        $this->assertSame(SubscriptionStatus::Locked, $tenant->refresh()->subscription_status);
    }

    public function test_a_paying_salon_cannot_be_extended_here(): void
    {
        $tenant = $this->trialTenant();
        SubscriptionPayment::query()->create(['tenant_id' => $tenant->id, 'amount' => 999, 'gst_amount' => 0, 'method' => 'upi', 'period_start' => now(), 'period_end' => now()->addMonth()]);

        $this->actingAs($this->operator, 'super_admin')->getFromSuperAdmin("/trials/{$tenant->id}/extend")->assertNotFound();
    }

    public function test_unknown_salon_is_not_found(): void
    {
        $this->actingAs($this->operator, 'super_admin')->getFromSuperAdmin('/trials/999999')->assertNotFound();
    }

    public function test_admin_salon_list_marks_offer_salons_and_counts_places(): void
    {
        app(PlatformSettingsService::class)->setMany([PlatformSettingsService::LaunchOfferEnabled => '0']);
        Tenant::factory()->create(['name' => 'Offer Salon', 'launch_offer_at' => now()]);

        $this->actingAs(PlatformAdmin::factory()->create(), 'super_admin')
            ->getFromSuperAdmin('/tenants')
            ->assertSee('Launch offer (off): 1 of 10 places used, 9 left.')
            ->assertSee('sfp-pill-purple">Launch offer</span>', false);
    }
}
