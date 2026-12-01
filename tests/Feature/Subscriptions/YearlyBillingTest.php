<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\PaymentRequest;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\ActsAsTenant;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class YearlyBillingTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase, RegistersSalons;

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return [
            'plan_id' => Plan::query()->where('slug', 'growth')->value('id'),
            'period' => 'yearly',
            'paid_on' => now()->toDateString(),
            'mode' => 'neft',
            'utr' => 'NEFT0000999888',
            ...$overrides,
        ];
    }

    private function actAsLockedOwner(string $planSlug = 'growth', string $billingPeriod = 'monthly'): User
    {
        Storage::fake('local');
        Storage::fake('public');

        $this->setUpTenant();
        $this->setUpBranch();
        $this->seed(PermissionSeeder::class);
        $this->seed(PlanSeeder::class);

        $this->tenant->update([
            'plan_id' => Plan::query()->where('slug', $planSlug)->value('id'),
            'subscription_status' => SubscriptionStatus::Locked,
            'billing_period' => $billingPeriod,
        ]);

        $owner = User::factory()->for($this->tenant)->create();
        $owner->assignRole('Owner');
        $this->assignToBranch($owner);

        return $owner;
    }

    public function test_web_register_with_yearly_persists_billing_period(): void
    {
        $this->setUpRegistration();
        Mail::fake();

        $this->post($this->mainUrl('/register'), $this->registrationPayload(['plan_slug' => 'growth', 'billing_period' => 'yearly']))->assertRedirect();

        $this->assertSame('yearly', Tenant::query()->firstOrFail()->billing_period);
    }

    public function test_api_register_with_yearly_returns_amount_due_and_period_months(): void
    {
        $this->setUpRegistration();
        Mail::fake();

        $response = $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload(['plan_slug' => 'growth', 'pay_now' => true, 'billing_period' => 'yearly']));

        $response->assertCreated()
            ->assertJsonPath('billing_period', 'yearly')
            ->assertJsonPath('amount_due', 9990)
            ->assertJsonPath('period_months', 12)
            ->assertJsonPath('plan.slug', 'growth')
            ->assertJsonStructure(['message', 'slug', 'email', 'pay_now', 'plan', 'renew_url']);
        $this->assertSame('yearly', Tenant::query()->firstOrFail()->billing_period);
    }

    public function test_api_register_monthly_returns_first_month_amount(): void
    {
        $this->setUpRegistration();
        Mail::fake();

        $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload(['plan_slug' => 'starter']))
            ->assertCreated()
            ->assertJsonPath('billing_period', 'monthly')
            ->assertJsonPath('amount_due', 499)
            ->assertJsonPath('period_months', 1);
    }

    public function test_yearly_is_coerced_to_monthly_when_plan_has_no_yearly_price(): void
    {
        $this->setUpRegistration();
        Mail::fake();
        Plan::query()->where('slug', 'starter')->update(['price_yearly' => null]);

        $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload(['plan_slug' => 'starter', 'billing_period' => 'yearly']))
            ->assertCreated()
            ->assertJsonPath('billing_period', 'monthly')
            ->assertJsonPath('amount_due', 499)
            ->assertJsonPath('period_months', 1);
        $this->assertSame('monthly', Tenant::query()->firstOrFail()->billing_period);
    }

    public function test_invalid_billing_period_is_rejected(): void
    {
        $this->setUpRegistration();

        $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload(['billing_period' => 'weekly']))
            ->assertStatus(422)->assertJsonValidationErrors('billing_period');
    }

    public function test_verify_success_shows_yearly_amount_for_pay_now_signup(): void
    {
        $this->setUpRegistration();
        Mail::fake();
        $this->post($this->mainUrl('/register'), $this->registrationPayload(['plan_slug' => 'growth', 'pay_now' => '1', 'billing_period' => 'yearly']));
        $tenant = Tenant::query()->firstOrFail();

        $response = $this->get(URL::temporarySignedRoute('registration.verify', now()->addHour(), ['tenantId' => $tenant->id]));

        $response->assertOk()->assertSee('9,990')->assertSee('for 12 months, + 18% GST');
    }

    public function test_verify_success_shows_first_month_for_monthly_pay_now_signup(): void
    {
        $this->setUpRegistration();
        Mail::fake();
        $this->post($this->mainUrl('/register'), $this->registrationPayload(['plan_slug' => 'growth', 'pay_now' => '1']));
        $tenant = Tenant::query()->firstOrFail();

        $response = $this->get(URL::temporarySignedRoute('registration.verify', now()->addHour(), ['tenantId' => $tenant->id]));

        $response->assertOk()->assertSee('999')->assertSee('for the first month, + 18% GST');
    }

    public function test_subscription_page_renders_toggle_and_yearly_prices(): void
    {
        $owner = $this->actAsLockedOwner();

        $response = $this->actingAs($owner)->getFromTenant('/subscription?period=yearly');

        $response->assertOk()
            ->assertSee('Monthly')
            ->assertSee('Yearly')
            ->assertSee('9,990')
            ->assertSee('<span data-per>year</span>', false)
            ->assertSee('Most popular')
            ->assertSee('Save');
    }

    public function test_subscription_page_preselects_yearly_from_tenant_billing_period(): void
    {
        $owner = $this->actAsLockedOwner('growth', 'yearly');

        $response = $this->actingAs($owner)->getFromTenant('/subscription');

        $response->assertOk()
            ->assertSee('Yearly (12 months)')
            ->assertSee('9,990.00')
            ->assertSee('1,798.20')
            ->assertSee('11,788.20')
            ->assertSee('name="period" id="period-input" value="yearly"', false);
    }

    public function test_subscription_page_defaults_to_monthly_for_monthly_tenants(): void
    {
        $owner = $this->actAsLockedOwner();

        $this->actingAs($owner)->getFromTenant('/subscription')
            ->assertSee('Monthly (1 month)')
            ->assertSee('1,178.82')
            ->assertSee('name="period" id="period-input" value="monthly"', false);
    }

    public function test_yearly_payment_request_stores_gst_inclusive_yearly_amount(): void
    {
        $owner = $this->actAsLockedOwner();

        $this->actingAs($owner)->postToTenant('/subscription/payment-requests', $this->payload())->assertSessionHasNoErrors();

        $this->assertDatabaseHas('payment_requests', ['tenant_id' => $this->tenant->id, 'months' => 12, 'amount' => 11788.20]);
    }

    public function test_yearly_is_rejected_for_plan_without_yearly_price(): void
    {
        $owner = $this->actAsLockedOwner();
        $plan = Plan::query()->where('slug', 'starter')->firstOrFail();
        $plan->update(['price_yearly' => null]);

        $response = $this->actingAs($owner)->postToTenant('/subscription/payment-requests', $this->payload(['plan_id' => $plan->id]));

        $response->assertSessionHasErrors('period');
        $this->assertSame(0, PaymentRequest::query()->count());
    }

    public function test_custom_price_tenant_pays_custom_price_with_gst(): void
    {
        $owner = $this->actAsLockedOwner();
        $this->tenant->update(['custom_price' => 500]);

        $this->actingAs($owner)->postToTenant('/subscription/payment-requests', $this->payload())->assertSessionHasNoErrors();

        $this->assertDatabaseHas('payment_requests', ['tenant_id' => $this->tenant->id, 'months' => 12, 'amount' => 7080]);
    }
}
