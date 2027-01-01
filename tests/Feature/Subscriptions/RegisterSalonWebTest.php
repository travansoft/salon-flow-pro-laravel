<?php

namespace Tests\Feature\Subscriptions;

use App\Mail\VerifySalonMail;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\OpensLaunchOffer;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class RegisterSalonWebTest extends TestCase
{
    use OpensLaunchOffer;
    use RefreshDatabase, RegistersSalons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRegistration();
        Mail::fake();
        $this->closeLaunchOffer();
    }

    public function test_pricing_page_shows_active_plans_and_register_page_shows_form(): void
    {
        $this->get($this->mainUrl('/pricing'))->assertOk()
            ->assertSee('Starter')
            ->assertSee('Growth')
            ->assertSee('499');

        $this->get($this->mainUrl('/register'))->assertOk()
            ->assertSee('Start your 30-day free trial')
            ->assertSee('name="website"', false);
    }

    public function test_pricing_page_hides_inactive_plans(): void
    {
        Plan::query()->where('slug', 'pro')->update(['is_active' => false]);

        $response = $this->get($this->mainUrl('/pricing'));

        $response->assertOk()->assertDontSee('Pro</h3>', false);
    }

    public function test_register_page_uses_configured_trial_days(): void
    {
        PlatformSetting::query()->where('key', 'trial_days')->update(['value' => '30']);

        $response = $this->get($this->mainUrl('/register'));

        $response->assertSee('Start your 30-day free trial');
    }

    public function test_register_page_renders(): void
    {
        $this->get($this->mainUrl('/register'))->assertOk()->assertSee('Salon name');
    }

    public function test_valid_registration_creates_pending_tenant_and_queues_verification_mail(): void
    {
        $response = $this->post($this->mainUrl('/register'), $this->registrationPayload());

        $response->assertRedirect($this->mainUrl('/register/sent'));
        $this->assertDatabaseHas('tenants', [
            'slug' => 'glowstudio',
            'is_active' => false,
            'subscription_status' => 'pending_verification',
            'owner_email' => 'asha@example.com',
        ]);
        Mail::assertQueued(VerifySalonMail::class, fn (VerifySalonMail $mail): bool => $mail->hasTo('asha@example.com'));
    }

    public function test_sent_page_shows_email_after_registration(): void
    {
        $this->post($this->mainUrl('/register'), $this->registrationPayload());

        $this->get($this->mainUrl('/register/sent'))
            ->assertOk()
            ->assertSee('asha@example.com');
    }

    public function test_sent_page_redirects_to_form_without_registration(): void
    {
        $this->get($this->mainUrl('/register/sent'))->assertRedirect($this->mainUrl('/register'));
    }

    public function test_validation_rejects_missing_and_weak_fields(): void
    {
        $response = $this->post($this->mainUrl('/register'), [
            'password' => 'short',
            'password_confirmation' => 'different',
        ]);

        $response->assertSessionHasErrors(['salon_name', 'owner_name', 'email', 'phone', 'username', 'password']);
        $this->assertDatabaseCount('tenants', 0);
    }

    public function test_validation_rejects_password_without_matching_confirmation(): void
    {
        $response = $this->post($this->mainUrl('/register'), $this->registrationPayload(['password_confirmation' => 'nope']));

        $response->assertSessionHasErrors('password');
    }

    public function test_validation_rejects_invalid_email_and_username(): void
    {
        $response = $this->post($this->mainUrl('/register'), $this->registrationPayload([
            'email' => 'not-an-email',
            'username' => 'has spaces',
        ]));

        $response->assertSessionHasErrors(['email', 'username']);
    }

    public function test_duplicate_owner_email_is_rejected(): void
    {
        $this->post($this->mainUrl('/register'), $this->registrationPayload());

        $response = $this->post($this->mainUrl('/register'), $this->registrationPayload(['salon_name' => 'Another Salon', 'email' => 'ASHA@example.com']));

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('tenants', 1);
    }

    public function test_same_salon_name_gets_a_distinct_slug(): void
    {
        $this->post($this->mainUrl('/register'), $this->registrationPayload());
        $this->post($this->mainUrl('/register'), $this->registrationPayload(['email' => 'second@example.com']));

        $this->assertDatabaseHas('tenants', ['slug' => 'glowstudio']);
        $this->assertDatabaseHas('tenants', ['slug' => 'glowstudio2']);
    }

    public function test_filled_honeypot_creates_nothing_but_looks_successful(): void
    {
        $response = $this->post($this->mainUrl('/register'), $this->registrationPayload(['website' => 'http://spam.test']));

        $response->assertRedirect($this->mainUrl('/register/sent'));
        $this->assertDatabaseCount('tenants', 0);
        Mail::assertNothingQueued();
    }

    public function test_registration_is_throttled_per_ip(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post($this->mainUrl('/register'), $this->registrationPayload(['email' => "user{$attempt}@example.com"]));
        }

        $response = $this->post($this->mainUrl('/register'), $this->registrationPayload(['email' => 'user6@example.com']));

        $response->assertStatus(429);
        $this->assertSame(5, Tenant::query()->count());
    }

    public function test_unknown_salon_path_still_returns_not_found(): void
    {
        $this->get($this->mainUrl('/some-unknown-salon/login'))->assertNotFound();
    }
}
