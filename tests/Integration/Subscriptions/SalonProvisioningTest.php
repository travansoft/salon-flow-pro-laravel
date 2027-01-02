<?php

namespace Tests\Integration\Subscriptions;

use App\Mail\VerifySalonMail;
use App\Models\Branch;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\SalonRegistrationService;
use App\Services\TenantProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\OpensLaunchOffer;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class SalonProvisioningTest extends TestCase
{
    use OpensLaunchOffer;
    use RefreshDatabase, RegistersSalons;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpRegistration();
        $this->closeLaunchOffer();
    }

    /** @return array<string, string> */
    private function data(array $overrides = []): array
    {
        return array_merge([
            'salon_name' => 'Glow Studio',
            'owner_name' => 'Asha Nair',
            'email' => 'asha@example.com',
            'phone' => '9876543210',
            'username' => 'asha',
            'password' => 'secret-pass-1',
        ], $overrides);
    }

    public function test_provisioning_creates_tenant_branch_owner_role_and_branch_attachment(): void
    {
        $result = app(TenantProvisioningService::class)->provision($this->data());

        $tenant = $result['tenant'];
        $this->assertDatabaseHas('tenants', ['id' => $tenant->id, 'slug' => 'glowstudio', 'subdomain' => 'glowstudio', 'phone' => '9876543210']);
        $this->assertDatabaseHas('branches', [
            'tenant_id' => $tenant->id,
            'name' => 'Main Branch',
            'slug' => 'main',
            'invoice_prefix' => 'INV',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('users', ['tenant_id' => $tenant->id, 'username' => 'asha', 'email' => 'asha@example.com']);

        $owner = User::query()->withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();
        $branch = Branch::query()->withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertTrue($owner->hasRole('Owner'));
        $this->assertTrue(Hash::check('secret-pass-1', $owner->password));
        $this->assertNotSame('secret-pass-1', $owner->password);
        $this->assertDatabaseHas('user_branch', ['user_id' => $owner->id, 'branch_id' => $branch->id]);
        $this->assertTrue($tenant->plan->is(Plan::query()->where('slug', 'growth')->first()));
    }

    public function test_a_new_salon_starts_on_5_percent_gst_and_the_short_invoice_format(): void
    {
        $tenant = app(TenantProvisioningService::class)->provision($this->data())['tenant'];

        $this->assertDatabaseHas('tenants', ['id' => $tenant->id, 'default_gst_rate' => 5, 'short_invoice_number' => true]);
    }

    public function test_same_username_can_exist_in_two_tenants(): void
    {
        $service = app(TenantProvisioningService::class);

        $service->provision($this->data());
        $service->provision($this->data(['salon_name' => 'Second Salon', 'email' => 'b@example.com']));

        $this->assertSame(2, DB::table('users')->where('username', 'asha')->count());
    }

    public function test_verified_owner_can_log_in_on_their_subdomain(): void
    {
        Mail::fake();
        $tenant = app(SalonRegistrationService::class)->register($this->data());
        $this->followingRedirects()->get(URL::temporarySignedRoute('registration.verify', now()->addHour(), ['tenantId' => $tenant->id]))->assertOk();

        $response = $this->post("http://{$tenant->subdomain}.salonflow.test/login", ['username' => 'asha', 'password' => 'secret-pass-1']);

        $response->assertRedirect();
        $this->assertAuthenticated();
        $this->get("http://{$tenant->subdomain}.salonflow.test/dashboard")->assertOk();
    }

    public function test_unverified_owner_cannot_reach_the_tenant(): void
    {
        Mail::fake();
        $tenant = app(SalonRegistrationService::class)->register($this->data());

        $this->post("http://{$tenant->subdomain}.salonflow.test/login", ['username' => 'asha', 'password' => 'secret-pass-1'])
            ->assertNotFound();
        $this->assertGuest();
    }

    public function test_verification_mail_is_pushed_to_the_queue_not_sent_inline(): void
    {
        Queue::fake();

        app(SalonRegistrationService::class)->register($this->data());

        Queue::assertPushed(SendQueuedMailable::class, fn (SendQueuedMailable $job): bool => $job->mailable instanceof VerifySalonMail);
    }

    public function test_verification_mail_renders_slug_trial_days_and_signed_link(): void
    {
        Mail::fake();
        app(SalonRegistrationService::class)->register($this->data());

        Mail::assertQueued(VerifySalonMail::class, function (VerifySalonMail $mail): bool {
            $html = $mail->render();

            $this->assertStringContainsString('glowstudio', $html);
            $this->assertStringContainsString('30-day free trial', $html);
            $this->assertStringContainsString('signature=', $html);

            return true;
        });
    }

    public function test_verification_link_expires_after_forty_eight_hours(): void
    {
        Mail::fake();
        $tenant = app(SalonRegistrationService::class)->register($this->data());
        $url = null;
        Mail::assertQueued(VerifySalonMail::class, function (VerifySalonMail $mail) use (&$url): bool {
            $url = $mail->verificationUrl;

            return true;
        });

        $this->travel(49)->hours();
        $this->get($url)->assertSee('This link is not valid');

        $this->assertFalse(Tenant::query()->findOrFail($tenant->id)->is_active);
    }
}
