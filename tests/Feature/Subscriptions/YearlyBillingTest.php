<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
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
}
