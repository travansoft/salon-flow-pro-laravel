<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Mail\VerifySalonMail;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\OpensLaunchOffer;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class VerifySalonEmailTest extends TestCase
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

    private function registerTenant(): Tenant
    {
        $this->post($this->mainUrl('/register'), $this->registrationPayload());

        return Tenant::query()->where('slug', 'glowstudio')->firstOrFail();
    }

    private function verificationUrl(Tenant $tenant, ?Carbon $expiresAt = null): string
    {
        return URL::temporarySignedRoute('registration.verify', $expiresAt ?? now()->addHours(48), ['tenantId' => $tenant->id]);
    }

    public function test_valid_link_activates_tenant_and_starts_trial(): void
    {
        $tenant = $this->registerTenant();

        $response = $this->followingRedirects()->get($this->verificationUrl($tenant));

        $response->assertOk()->assertSee('glowstudio')->assertSee('/glowstudio/login');
        $tenant->refresh();
        $this->assertTrue($tenant->is_active);
        $this->assertSame(SubscriptionStatus::Trialing, $tenant->subscription_status);
        $this->assertEqualsWithDelta(now()->addDays(30)->timestamp, $tenant->trial_ends_at->timestamp, 5);
    }

    public function test_sign_in_button_points_to_the_salon_path_login(): void
    {
        $tenant = $this->registerTenant();
        $mainDomain = config('tenancy.main_domain');

        $response = $this->followingRedirects()->get($this->verificationUrl($tenant));

        $response->assertOk()
            ->assertSee('Sign in to your salon')
            ->assertSee("{$mainDomain}/glowstudio/login", false)
            ->assertDontSee("glowstudio.{$mainDomain}", false);
    }

    public function test_verification_mail_is_branded_trava_salon_only(): void
    {
        config(['app.name' => 'SalonFlow Pro']);
        $this->registerTenant();

        Mail::assertQueued(VerifySalonMail::class, function (VerifySalonMail $mail): bool {
            $mail->assertSeeInHtml('Trava Salon');
            $mail->assertDontSeeInHtml('SalonFlow');
            $mail->assertDontSeeInText('SalonFlow');

            return true;
        });
    }

    public function test_mail_contains_a_working_signed_link(): void
    {
        $tenant = $this->registerTenant();

        Mail::assertQueued(VerifySalonMail::class, function (VerifySalonMail $mail) use ($tenant): bool {
            $this->followingRedirects()->get($mail->verificationUrl)->assertOk();

            return $mail->tenant->is($tenant);
        });
        $this->assertTrue($tenant->refresh()->is_active);
    }

    public function test_verifying_twice_does_not_restart_the_trial(): void
    {
        $tenant = $this->registerTenant();
        $url = $this->verificationUrl($tenant);

        $this->get($url);
        $firstEnd = $tenant->refresh()->trial_ends_at;
        $this->travel(3)->days();
        $this->followingRedirects()->get($url)->assertOk();

        $this->assertTrue($tenant->refresh()->trial_ends_at->equalTo($firstEnd));
        $this->assertDatabaseCount('subscription_events', 1);
    }

    public function test_expired_link_is_rejected_with_friendly_page(): void
    {
        $tenant = $this->registerTenant();

        $response = $this->get($this->verificationUrl($tenant, now()->subMinute()));

        $response->assertOk()->assertSee('This link is not valid');
        $this->assertFalse($tenant->refresh()->is_active);
    }

    public function test_tampered_link_is_rejected(): void
    {
        $tenant = $this->registerTenant();
        $other = Tenant::factory()->create(['is_active' => false, 'subscription_status' => 'pending_verification']);
        $url = str_replace("/verify/{$tenant->id}", "/verify/{$other->id}", $this->verificationUrl($tenant));

        $response = $this->get($url);

        $response->assertOk()->assertSee('This link is not valid');
        $this->assertFalse($other->refresh()->is_active);
        $this->assertFalse($tenant->refresh()->is_active);
    }

    public function test_unsigned_link_is_rejected(): void
    {
        $tenant = $this->registerTenant();

        $this->get($this->mainUrl("/register/verify/{$tenant->id}"))->assertSee('This link is not valid');

        $this->assertFalse($tenant->refresh()->is_active);
    }

    public function test_verified_tenant_can_be_resolved_by_slug_afterwards(): void
    {
        $tenant = $this->registerTenant();
        $this->get($this->mainUrl('/glowstudio/login'))->assertNotFound();

        $this->get($this->verificationUrl($tenant));

        $this->get($this->mainUrl('/glowstudio/login'))->assertOk();
    }

    public function test_resend_queues_a_new_mail_for_pending_registration(): void
    {
        $this->registerTenant();

        $response = $this->post($this->mainUrl('/register/resend'), ['email' => 'asha@example.com']);

        $response->assertRedirect($this->mainUrl('/register/sent'));
        Mail::assertQueued(VerifySalonMail::class, 2);
    }

    public function test_resend_for_unknown_email_sends_nothing_and_does_not_reveal_it(): void
    {
        $response = $this->post($this->mainUrl('/register/resend'), ['email' => 'nobody@example.com']);

        $response->assertRedirect($this->mainUrl('/register/sent'));
        Mail::assertNothingQueued();
    }

    public function test_resend_does_not_mail_already_verified_salon(): void
    {
        $tenant = $this->registerTenant();
        $this->get($this->verificationUrl($tenant));

        $this->post($this->mainUrl('/register/resend'), ['email' => 'asha@example.com']);

        Mail::assertQueued(VerifySalonMail::class, 1);
    }

    public function test_resend_requires_a_valid_email(): void
    {
        $this->post($this->mainUrl('/register/resend'), ['email' => 'nope'])->assertSessionHasErrors('email');
    }

    public function test_resend_is_throttled(): void
    {
        foreach (range(1, 3) as $attempt) {
            $this->post($this->mainUrl('/register/resend'), ['email' => 'nobody@example.com']);
        }

        $this->post($this->mainUrl('/register/resend'), ['email' => 'nobody@example.com'])->assertStatus(429);
    }
}
