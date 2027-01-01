<?php

namespace Tests\Regression\Email;

use App\Enums\SubscriptionStatus;
use App\Models\Tenant;
use App\Services\AdminNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\RegistersSalons;
use Tests\TestCase;

class AdminMailFailureNeverBlocksSignupFixTest extends TestCase
{
    use RefreshDatabase, RegistersSalons;

    public function test_a_broken_admin_notification_no_longer_stops_the_salon_from_activating(): void
    {
        $this->setUpRegistration();
        Mail::fake();
        app(AdminNotificationService::class)->save(['ops@example.com']);
        $this->post($this->mainUrl('/register'), $this->registrationPayload());
        $tenant = Tenant::query()->where('slug', 'glowstudio')->firstOrFail();

        Mail::swap(\Mockery::mock(MailManager::class)->shouldReceive('to')->andThrow(new \RuntimeException('smtp down'))->getMock());

        $response = $this->followingRedirects()->get(URL::temporarySignedRoute('registration.verify', now()->addHours(48), ['tenantId' => $tenant->id]));

        $response->assertOk()->assertSee('Your salon is ready');
        $this->assertSame(SubscriptionStatus::Trialing, $tenant->refresh()->subscription_status);
    }
}
