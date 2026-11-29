<?php

namespace Tests\Integration\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\PaymentRequest;
use App\Models\Plan;
use App\Models\Tenant;
use App\Services\SalonRegistrationService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class PayNowSignupTest extends TestCase
{
    use RefreshDatabase, RegistersSalons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRegistration();
        Mail::fake();
    }

    private function register(array $overrides = []): Tenant
    {
        return app(SalonRegistrationService::class)->register([
            'salon_name' => 'Glow Studio',
            'owner_name' => 'Asha Nair',
            'email' => 'asha@example.com',
            'phone' => '9876543210',
            'username' => 'asha',
            'password' => 'secret-pass-1',
            ...$overrides,
        ]);
    }

    public function test_pay_now_verification_persists_locked_active_tenant_with_event(): void
    {
        $tenant = $this->register(['plan_slug' => 'pro', 'pay_now' => true]);

        app(SalonRegistrationService::class)->verify($tenant);

        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'is_active' => true,
            'subscription_status' => 'locked',
            'signup_mode' => 'pay_now',
            'trial_ends_at' => null,
        ]);
        $this->assertDatabaseHas('subscription_events', ['tenant_id' => $tenant->id, 'type' => 'verified', 'reason' => 'Awaiting first payment']);
    }

    public function test_trial_verification_persists_trialing_tenant_with_chosen_plan(): void
    {
        $tenant = $this->register(['plan_slug' => 'starter']);

        app(SalonRegistrationService::class)->verify($tenant);

        $tenant->refresh();
        $this->assertSame(SubscriptionStatus::Trialing, $tenant->subscription_status);
        $this->assertSame('starter', $tenant->plan->slug);
        $this->assertNotNull($tenant->trial_ends_at);
    }

    public function test_approving_first_payment_activates_a_locked_pay_now_tenant_from_today(): void
    {
        $tenant = $this->register(['plan_slug' => 'pro', 'pay_now' => true]);
        $tenant = app(SalonRegistrationService::class)->verify($tenant);
        $request = PaymentRequest::factory()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $tenant->plan_id,
            'amount' => 1999,
            'months' => 2,
            'mode' => 'upi',
        ]);

        app(SubscriptionService::class)->approvePaymentRequest($request);

        $tenant->refresh();
        $this->assertSame(SubscriptionStatus::Active, $tenant->subscription_status);
        $this->assertSame(Plan::query()->where('slug', 'pro')->value('id'), $tenant->plan_id);
        $this->assertSame(now()->addMonthsNoOverflow(2)->toDateString(), $tenant->subscription_ends_at->toDateString());
        $this->assertFalse(app(SubscriptionService::class)->isLocked($tenant));
    }
}
