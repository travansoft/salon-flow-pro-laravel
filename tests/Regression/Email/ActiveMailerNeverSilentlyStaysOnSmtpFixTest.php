<?php

namespace Tests\Regression\Email;

use App\Models\PlatformAdmin;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class ActiveMailerNeverSilentlyStaysOnSmtpFixTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    private PlatformAdmin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
        $this->admin = PlatformAdmin::factory()->create();
    }

    public function test_saving_graph_credentials_no_longer_leaves_the_admin_believing_graph_is_active(): void
    {
        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings/sender', [
            'mailer' => 'log',
            'from_address' => 'noreply@example.com',
        ]);

        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings/graph', [
            'tenant_id' => 'contoso.onmicrosoft.com',
            'client_id' => '22222222-2222-2222-2222-222222222222',
            'client_secret' => 'graph-secret',
        ]);

        $this->assertSame('log', app(PlatformSettingsService::class)->get(PlatformSettingsService::MailMailer));

        $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/email-settings')
            ->assertSee('Log only (development)')
            ->assertSee('Not in use');
    }

    public function test_saving_smtp_does_not_wipe_the_graph_credentials(): void
    {
        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings/graph', [
            'tenant_id' => 'contoso.onmicrosoft.com',
            'client_id' => '22222222-2222-2222-2222-222222222222',
            'client_secret' => 'graph-secret',
        ]);

        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings/smtp', [
            'host' => 'smtp.example.com',
            'port' => 587,
            'encryption' => 'tls',
        ]);

        $settings = app(PlatformSettingsService::class);
        $this->assertSame('contoso.onmicrosoft.com', $settings->get(PlatformSettingsService::MailGraphTenantId));
        $this->assertNotNull($settings->get(PlatformSettingsService::MailGraphClientSecret));
    }

    public function test_graph_can_no_longer_be_activated_without_credentials(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings/sender', [
            'mailer' => 'graph',
            'from_address' => 'noreply@example.com',
        ]);

        $response->assertSessionHasErrors('mailer');
        $this->assertNull(app(PlatformSettingsService::class)->get(PlatformSettingsService::MailMailer));
    }
}
