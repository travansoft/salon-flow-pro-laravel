<?php

namespace Tests\Unit\Email;

use App\Services\AdminNotificationService;
use App\Services\MailSettingsService;
use App\Services\SuperAdmin\EmailSettingsService;
use App\Services\SuperAdmin\SuperAdminActivityLogger;
use Mockery;
use Tests\TestCase;

class EmailSettingsOverviewTest extends TestCase
{
    /** @return array<string, mixed> */
    private function current(array $overrides = []): array
    {
        return array_merge([
            'mailer' => null,
            'host' => null,
            'port' => '587',
            'encryption' => 'tls',
            'username' => null,
            'password_saved' => false,
            'from_address' => null,
            'from_name' => null,
            'graph_tenant_id' => null,
            'graph_client_id' => null,
            'graph_secret_saved' => false,
        ], $overrides);
    }

    private function overview(array $current): array
    {
        $mailSettings = Mockery::mock(MailSettingsService::class);
        $mailSettings->shouldReceive('current')->andReturn($this->current($current));

        $notifications = Mockery::mock(AdminNotificationService::class);
        $notifications->shouldReceive('recipients')->andReturn([]);

        return (new EmailSettingsService($mailSettings, Mockery::mock(SuperAdminActivityLogger::class), $notifications))->overview();
    }

    public function test_nothing_saved_reports_the_server_default_and_nothing_configured(): void
    {
        $overview = $this->overview([]);

        $this->assertStringStartsWith('Server default (', $overview['active_label']);
        $this->assertFalse($overview['smtp_configured']);
        $this->assertFalse($overview['graph_configured']);
        $this->assertFalse($overview['smtp_active']);
        $this->assertFalse($overview['graph_active']);
    }

    public function test_graph_active_and_configured_is_reported(): void
    {
        $overview = $this->overview([
            'mailer' => 'graph',
            'graph_tenant_id' => 't',
            'graph_client_id' => 'c',
            'graph_secret_saved' => true,
        ]);

        $this->assertSame('Microsoft 365 (Graph)', $overview['active_label']);
        $this->assertTrue($overview['graph_active']);
        $this->assertTrue($overview['graph_configured']);
        $this->assertFalse($overview['smtp_active']);
    }

    public function test_graph_without_a_saved_secret_is_not_configured(): void
    {
        $overview = $this->overview(['graph_tenant_id' => 't', 'graph_client_id' => 'c', 'graph_secret_saved' => false]);

        $this->assertFalse($overview['graph_configured']);
    }

    public function test_smtp_with_a_host_is_configured(): void
    {
        $overview = $this->overview(['mailer' => 'smtp', 'host' => 'smtp.example.com']);

        $this->assertSame('SMTP', $overview['active_label']);
        $this->assertTrue($overview['smtp_active']);
        $this->assertTrue($overview['smtp_configured']);
    }
}
