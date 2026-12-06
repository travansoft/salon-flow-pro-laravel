<?php

namespace Tests\Regression\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Tenant;
use App\Services\SalonRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class PayNowSignupNeverStartsTrialFixTest extends TestCase
{
    use RefreshDatabase, RegistersSalons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRegistration();
        Mail::fake();
    }

    private function verify(Tenant $tenant): void
    {
        $this->get(URL::temporarySignedRoute('registration.verify', now()->addHour(), ['tenantId' => $tenant->id]));
    }

    public function test_pay_now_signup_never_starts_a_trial(): void
    {
        $this->post($this->mainUrl('/register'), $this->registrationPayload(['pay_now' => '1']));
        $tenant = Tenant::query()->firstOrFail();

        $this->verify($tenant);
        $this->verify($tenant);

        $tenant->refresh();
        $this->assertNotSame(SubscriptionStatus::Trialing, $tenant->subscription_status);
        $this->assertNull($tenant->trial_ends_at);
        $this->assertDatabaseCount('subscription_events', 1);
    }

    public function test_trial_signup_with_a_chosen_plan_keeps_that_plan(): void
    {
        $this->post($this->mainUrl('/register'), $this->registrationPayload(['plan_slug' => 'pro']));
        $tenant = Tenant::query()->firstOrFail();

        $this->verify($tenant);

        $tenant->refresh();
        $this->assertSame(SubscriptionStatus::Trialing, $tenant->subscription_status);
        $this->assertSame('pro', $tenant->plan->slug);
    }

    public function test_auto_generated_salon_id_never_contains_a_hyphen(): void
    {
        foreach (['Mejora Make-Over!', 'A - B - C Salon', '---', 'Glow & Shine'] as $index => $name) {
            $tenant = app(SalonRegistrationService::class)->register([
                'salon_name' => $name,
                'owner_name' => 'Owner',
                'email' => "owner{$index}@example.com",
                'phone' => '9876543210',
                'username' => "owner{$index}",
                'password' => 'secret-pass-1',
            ]);

            $this->assertMatchesRegularExpression('/^[a-z0-9]{3,30}$/', $tenant->slug);
            $this->assertSame($tenant->slug, $tenant->subdomain);
        }
    }
}
