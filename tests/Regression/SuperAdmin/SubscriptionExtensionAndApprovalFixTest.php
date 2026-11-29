<?php

namespace Tests\Regression\SuperAdmin;

use App\Models\PaymentRequest;
use App\Models\Plan;
use App\Models\PlatformAdmin;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class SubscriptionExtensionAndApprovalFixTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    private PlatformAdmin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
        $this->admin = PlatformAdmin::factory()->create();
    }

    public function test_free_extension_of_an_expired_locked_tenant_unlocks_it_and_counts_from_today(): void
    {
        $tenant = Tenant::factory()->create([
            'subscription_status' => 'locked',
            'trial_ends_at' => now()->subDays(40),
        ]);

        $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/extend", ['days' => 10, 'reason' => 'Late payer']);

        $tenant->refresh();
        $this->assertNotSame('locked', $tenant->subscription_status->value);
        $this->assertSame(now()->addDays(10)->toDateString(), $tenant->trial_ends_at->toDateString());
        $this->assertDatabaseHas('subscription_events', ['tenant_id' => $tenant->id, 'type' => 'unlocked']);
    }

    public function test_approving_a_payment_request_twice_does_not_extend_validity_twice(): void
    {
        $tenant = Tenant::factory()->create(['subscription_status' => 'active', 'subscription_ends_at' => now()->addDays(5)]);
        $request = PaymentRequest::factory()->create(['tenant_id' => $tenant->id, 'months' => 1]);

        $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/payment-requests/{$request->id}/approve");
        $endsAfterFirst = $tenant->refresh()->subscription_ends_at->copy();

        $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/payment-requests/{$request->id}/approve");

        $this->assertTrue($endsAfterFirst->equalTo($tenant->refresh()->subscription_ends_at));
        $this->assertSame(1, SubscriptionPayment::where('payment_request_id', $request->id)->count());
        $this->assertSame(1, $tenant->refresh()->subscription_ends_at->isFuture() ? 1 : 0);
    }

    public function test_approving_then_rejecting_does_not_flip_an_approved_request(): void
    {
        $request = PaymentRequest::factory()->create();

        $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/payment-requests/{$request->id}/approve");
        $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/payment-requests/{$request->id}/reject", ['reason' => 'changed my mind']);

        $this->assertSame('approved', $request->refresh()->status);
    }

    public function test_changing_a_plan_price_does_not_alter_existing_payments(): void
    {
        $plan = Plan::factory()->create(['slug' => 'growth', 'price_monthly' => 999]);
        $tenant = Tenant::factory()->create(['plan_id' => $plan->id, 'subscription_status' => 'trialing', 'trial_ends_at' => now()->addDay()]);

        $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin("/tenants/{$tenant->id}/subscription/payment", ['amount' => 999, 'method' => 'upi', 'months' => 1]);
        $payment = SubscriptionPayment::where('tenant_id', $tenant->id)->firstOrFail();

        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin("/plans/{$plan->id}", [
            'name' => $plan->name,
            'slug' => 'growth',
            'price_monthly' => 1499,
            'max_users' => $plan->max_users,
            'max_branches' => $plan->max_branches,
        ]);

        $payment->refresh();
        $this->assertSame('999.00', $payment->amount);
        $this->assertSame('1499.00', $plan->refresh()->price_monthly);
    }
}
