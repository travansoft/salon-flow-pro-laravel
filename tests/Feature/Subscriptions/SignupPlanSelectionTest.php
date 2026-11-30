<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Mail\VerifySalonMail;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class SignupPlanSelectionTest extends TestCase
{
    use RefreshDatabase, RegistersSalons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRegistration();
        Mail::fake();
    }

    private function setting(string $key, string $value): void
    {
        PlatformSetting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    private function verify(Tenant $tenant): TestResponse
    {
        return $this->get(URL::temporarySignedRoute('registration.verify', now()->addHour(), ['tenantId' => $tenant->id]));
    }

    public function test_pricing_shows_trial_and_buy_now_buttons_for_every_plan(): void
    {
        $response = $this->get($this->mainUrl('/pricing'));

        $response->assertOk()
            ->assertSee('Start 14-day free trial')
            ->assertSee('/register?plan=starter&amp;mode=trial', false)
            ->assertSee('/register?plan=pro&amp;mode=pay', false);
        $this->assertSame(Plan::query()->where('is_active', true)->count(), substr_count($response->getContent(), 'Buy now</a>'));
    }

    public function test_pricing_hides_trial_buttons_when_trial_is_disabled(): void
    {
        $this->setting('trial_days', '0');

        $response = $this->get($this->mainUrl('/pricing'));

        $response->assertOk()->assertSee('Buy now')->assertDontSee('-day free trial');
    }

    public function test_register_preselects_plan_and_pay_mode_from_query(): void
    {
        $response = $this->get($this->mainUrl('/register?plan=pro&mode=pay'));

        $response->assertSee('name="plan_slug" value="pro"', false)
            ->assertSee('name="pay_now" value="1"', false)
            ->assertSee('Your plan starts as soon as your payment is confirmed.')
            ->assertSee(route('pricing'), false)
            ->assertDontSee('No trial');
    }

    public function test_register_ignores_an_unknown_plan_in_query(): void
    {
        $response = $this->get($this->mainUrl('/register?plan=nonsense&mode=trial'));

        $response->assertOk();
        $response->assertSee('name="plan_slug" value="growth"', false);
    }

    public function test_web_register_stores_chosen_plan_and_pay_mode(): void
    {
        $this->post($this->mainUrl('/register'), $this->registrationPayload(['plan_slug' => 'pro', 'pay_now' => '1']))->assertRedirect();

        $tenant = Tenant::query()->firstOrFail();
        $this->assertSame('pro', $tenant->plan->slug);
        $this->assertSame('pay_now', $tenant->signup_mode);
    }

    public function test_web_register_defaults_to_trial_plan_and_trial_mode(): void
    {
        $this->post($this->mainUrl('/register'), $this->registrationPayload());

        $tenant = Tenant::query()->firstOrFail();
        $this->assertSame('growth', $tenant->plan->slug);
        $this->assertSame('trial', $tenant->signup_mode);
    }

    public function test_web_register_rejects_unknown_and_inactive_plans(): void
    {
        Plan::query()->where('slug', 'starter')->update(['is_active' => false]);

        $this->post($this->mainUrl('/register'), $this->registrationPayload(['plan_slug' => 'nope']))->assertSessionHasErrors('plan_slug');
        $this->post($this->mainUrl('/register'), $this->registrationPayload(['plan_slug' => 'starter']))->assertSessionHasErrors('plan_slug');
        $this->assertDatabaseCount('tenants', 0);
    }

    public function test_api_register_returns_plan_pay_now_and_renew_url(): void
    {
        $response = $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload(['plan_slug' => 'starter', 'pay_now' => true]));

        $response->assertCreated()
            ->assertJsonStructure(['message', 'slug', 'email', 'pay_now', 'plan' => ['slug', 'name', 'price_monthly'], 'renew_url'])
            ->assertJsonPath('pay_now', true)
            ->assertJsonPath('plan.slug', 'starter')
            ->assertJsonPath('renew_url', route('subscription.show.bySlug', ['slug' => 'glowstudio']));
        $this->assertSame('pay_now', Tenant::query()->firstOrFail()->signup_mode);
    }

    public function test_api_register_defaults_when_plan_and_pay_now_omitted(): void
    {
        $response = $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload());

        $response->assertCreated()->assertJsonPath('pay_now', false)->assertJsonPath('plan.slug', 'growth');
    }

    public function test_api_register_rejects_invalid_plan_slug_and_non_boolean_pay_now(): void
    {
        $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload(['plan_slug' => 'ghost']))
            ->assertStatus(422)->assertJsonValidationErrors('plan_slug');
        $this->postJson($this->mainUrl('/api/v1/register'), $this->registrationPayload(['pay_now' => 'maybe']))
            ->assertStatus(422)->assertJsonValidationErrors('pay_now');
    }

    public function test_verify_for_pay_now_leaves_tenant_locked_and_shows_payment_instructions_and_amount(): void
    {
        $this->setting('payment_upi_enabled', '1');
        $this->setting('payment_upi_id', 'travasalon@upi');
        $this->post($this->mainUrl('/register'), $this->registrationPayload(['plan_slug' => 'pro', 'pay_now' => '1']));
        $tenant = Tenant::query()->firstOrFail();

        $response = $this->verify($tenant);

        $response->assertOk()
            ->assertSee('glowstudio')
            ->assertSee('travasalon@upi')
            ->assertSee('1,999')
            ->assertSee('for the first month, + 18% GST')
            ->assertSee('Log in to complete your payment')
            ->assertSee('/glowstudio/subscription');
        $tenant->refresh();
        $this->assertTrue($tenant->is_active);
        $this->assertSame(SubscriptionStatus::Locked, $tenant->subscription_status);
        $this->assertNull($tenant->trial_ends_at);
    }

    public function test_verify_for_trial_is_unchanged_and_shows_sign_in(): void
    {
        $this->post($this->mainUrl('/register'), $this->registrationPayload(['plan_slug' => 'starter']));
        $tenant = Tenant::query()->firstOrFail();

        $response = $this->verify($tenant);

        $response->assertOk()->assertSee('Sign in to your salon')->assertDontSee('Log in to complete your payment');
        $tenant->refresh();
        $this->assertSame(SubscriptionStatus::Trialing, $tenant->subscription_status);
        $this->assertSame('starter', $tenant->plan->slug);
    }

    public function test_verification_mail_mentions_paying_for_pay_now_signups(): void
    {
        $this->post($this->mainUrl('/register'), $this->registrationPayload(['pay_now' => '1']));

        Mail::assertQueued(VerifySalonMail::class, fn (VerifySalonMail $mail): bool => $mail->payNow);
    }
}
