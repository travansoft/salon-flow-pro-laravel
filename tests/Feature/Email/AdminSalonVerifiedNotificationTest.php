<?php

namespace Tests\Feature\Email;

use App\Mail\SalonVerifiedAdminMail;
use App\Mail\VerifySalonMail;
use App\Models\Tenant;
use App\Services\AdminNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class AdminSalonVerifiedNotificationTest extends TestCase
{
    use RefreshDatabase, RegistersSalons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRegistration();
        Mail::fake();
    }

    private function registerTenant(): Tenant
    {
        $this->post($this->mainUrl('/register'), $this->registrationPayload());

        return Tenant::query()->where('slug', 'glowstudio')->firstOrFail();
    }

    private function verify(Tenant $tenant): void
    {
        $this->get(URL::temporarySignedRoute('registration.verify', now()->addHours(48), ['tenantId' => $tenant->id]));
    }

    public function test_listed_admins_are_emailed_when_a_new_salon_verifies(): void
    {
        app(AdminNotificationService::class)->save(['ops@example.com', 'boss@example.com']);
        $tenant = $this->registerTenant();

        $this->verify($tenant);

        Mail::assertQueued(SalonVerifiedAdminMail::class, fn (SalonVerifiedAdminMail $mail): bool => $mail->hasTo('ops@example.com') && $mail->hasTo('boss@example.com') && $mail->tenant->is($tenant));
    }

    public function test_nobody_is_emailed_when_the_list_is_empty(): void
    {
        $this->verify($this->registerTenant());

        Mail::assertNotQueued(SalonVerifiedAdminMail::class);
    }

    public function test_registering_without_verifying_does_not_notify_admins(): void
    {
        app(AdminNotificationService::class)->save(['ops@example.com']);

        $this->registerTenant();

        Mail::assertNotQueued(SalonVerifiedAdminMail::class);
        Mail::assertQueued(VerifySalonMail::class);
    }

    public function test_opening_the_verification_link_twice_notifies_only_once(): void
    {
        app(AdminNotificationService::class)->save(['ops@example.com']);
        $tenant = $this->registerTenant();

        $this->verify($tenant);
        $this->verify($tenant);

        Mail::assertQueued(SalonVerifiedAdminMail::class, 1);
    }

    public function test_an_invalid_link_does_not_notify_admins(): void
    {
        app(AdminNotificationService::class)->save(['ops@example.com']);
        $tenant = $this->registerTenant();

        $this->get($this->mainUrl("/register/verify/{$tenant->id}"));

        Mail::assertNotQueued(SalonVerifiedAdminMail::class);
    }

    public function test_the_email_carries_the_salon_details(): void
    {
        app(AdminNotificationService::class)->save(['ops@example.com']);
        $tenant = $this->registerTenant();
        $this->verify($tenant);

        Mail::assertQueued(SalonVerifiedAdminMail::class, function (SalonVerifiedAdminMail $mail): bool {
            $mail->assertSeeInHtml('Glow Studio');
            $mail->assertSeeInHtml('glowstudio');
            $mail->assertSeeInHtml('asha@example.com');

            return true;
        });
    }
}
