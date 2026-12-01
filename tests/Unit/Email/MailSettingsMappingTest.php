<?php

namespace Tests\Unit\Email;

use App\Services\MailSettingsService;
use App\Services\PlatformSettingsService;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class MailSettingsMappingTest extends TestCase
{
    /** @return array<string, ?string> */
    private function stored(array $overrides = []): array
    {
        return array_merge([
            PlatformSettingsService::MailMailer => 'smtp',
            PlatformSettingsService::MailHost => 'smtp.example.com',
            PlatformSettingsService::MailPort => '587',
            PlatformSettingsService::MailEncryption => 'tls',
            PlatformSettingsService::MailUsername => 'mailer',
            PlatformSettingsService::MailPassword => Crypt::encryptString('s3cret'),
            PlatformSettingsService::MailFromAddress => 'hello@example.com',
            PlatformSettingsService::MailFromName => 'Trava',
        ], $overrides);
    }

    public function test_ssl_maps_to_smtps_scheme(): void
    {
        $config = app(MailSettingsService::class)->configFor($this->stored([PlatformSettingsService::MailEncryption => 'ssl', PlatformSettingsService::MailPort => '465']));

        $this->assertSame('smtps', $config['mail.mailers.smtp.scheme']);
        $this->assertSame(465, $config['mail.mailers.smtp.port']);
    }

    public function test_tls_maps_to_smtp_scheme_with_starttls(): void
    {
        $config = app(MailSettingsService::class)->configFor($this->stored());

        $this->assertSame('smtp', $config['mail.mailers.smtp.scheme']);
        $this->assertTrue($config['mail.mailers.smtp.auto_tls']);
    }

    public function test_none_maps_to_smtp_scheme_without_tls(): void
    {
        $config = app(MailSettingsService::class)->configFor($this->stored([PlatformSettingsService::MailEncryption => 'none']));

        $this->assertSame('smtp', $config['mail.mailers.smtp.scheme']);
        $this->assertFalse($config['mail.mailers.smtp.auto_tls']);
    }

    public function test_credentials_host_and_sender_are_mapped_with_password_decrypted(): void
    {
        $config = app(MailSettingsService::class)->configFor($this->stored());

        $this->assertSame('smtp', $config['mail.default']);
        $this->assertSame('smtp.example.com', $config['mail.mailers.smtp.host']);
        $this->assertSame('mailer', $config['mail.mailers.smtp.username']);
        $this->assertSame('s3cret', $config['mail.mailers.smtp.password']);
        $this->assertSame('hello@example.com', $config['mail.from.address']);
        $this->assertSame('Trava', $config['mail.from.name']);
    }

    public function test_log_mailer_only_switches_default_and_sender(): void
    {
        $config = app(MailSettingsService::class)->configFor($this->stored([PlatformSettingsService::MailMailer => 'log']));

        $this->assertSame('log', $config['mail.default']);
        $this->assertArrayNotHasKey('mail.mailers.smtp.host', $config);
    }

    public function test_graph_mailer_maps_credentials_with_secret_decrypted_and_from_as_sender(): void
    {
        $config = app(MailSettingsService::class)->configFor($this->stored([
            PlatformSettingsService::MailMailer => 'graph',
            PlatformSettingsService::MailGraphTenantId => 'tenant-1',
            PlatformSettingsService::MailGraphClientId => 'client-1',
            PlatformSettingsService::MailGraphClientSecret => Crypt::encryptString('graph-secret'),
        ]));

        $this->assertSame('graph', $config['mail.default']);
        $this->assertSame('tenant-1', $config['mail.mailers.graph.tenant_id']);
        $this->assertSame('client-1', $config['mail.mailers.graph.client_id']);
        $this->assertSame('graph-secret', $config['mail.mailers.graph.client_secret']);
        $this->assertSame('hello@example.com', $config['mail.mailers.graph.sender']);
        $this->assertArrayNotHasKey('mail.mailers.smtp.host', $config);
    }

    public function test_nothing_configured_maps_to_no_overrides(): void
    {
        $this->assertSame([], app(MailSettingsService::class)->configFor([]));
    }

    public function test_corrupt_password_is_treated_as_empty(): void
    {
        $config = app(MailSettingsService::class)->configFor($this->stored([PlatformSettingsService::MailPassword => 'not-encrypted']));

        $this->assertNull($config['mail.mailers.smtp.password']);
    }
}
