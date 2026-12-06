<?php

namespace Tests\Integration\Email;

use App\Models\PlatformSetting;
use App\Services\MailSettingsService;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MailSettingsRuntimeTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, ?string> */
    private function values(): array
    {
        return [
            PlatformSettingsService::MailMailer => 'smtp',
            PlatformSettingsService::MailHost => 'smtp.runtime.test',
            PlatformSettingsService::MailPort => '2525',
            PlatformSettingsService::MailEncryption => 'ssl',
            PlatformSettingsService::MailUsername => 'user1',
            PlatformSettingsService::MailPassword => 'plain-pass',
            PlatformSettingsService::MailFromAddress => 'noreply@runtime.test',
            PlatformSettingsService::MailFromName => 'Runtime',
        ];
    }

    public function test_saved_settings_change_the_mail_config_when_applied(): void
    {
        $service = app(MailSettingsService::class);
        $service->save($this->values());

        $service->apply();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.runtime.test', config('mail.mailers.smtp.host'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('plain-pass', config('mail.mailers.smtp.password'));
        $this->assertSame('noreply@runtime.test', config('mail.from.address'));
    }

    public function test_password_is_encrypted_at_rest(): void
    {
        app(MailSettingsService::class)->save($this->values());

        $raw = PlatformSetting::query()->where('key', PlatformSettingsService::MailPassword)->value('value');

        $this->assertNotSame('plain-pass', $raw);
        $this->assertSame('plain-pass', Crypt::decryptString($raw));
    }

    public function test_queue_worker_picks_up_new_settings_before_each_job(): void
    {
        $service = app(MailSettingsService::class);
        $service->save([...$this->values(), PlatformSettingsService::MailHost => 'first.test']);
        $service->apply();

        $service->save([...$this->values(), PlatformSettingsService::MailHost => 'second.test']);
        event(new JobProcessing('sync', new SyncJob(app(), '{}', 'sync', 'default')));

        $this->assertSame('second.test', config('mail.mailers.smtp.host'));
    }

    public function test_saved_graph_settings_send_through_microsoft_graph(): void
    {
        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['access_token' => 'tok', 'expires_in' => 3600]),
            'graph.microsoft.com/*' => Http::response('', 202),
        ]);

        $service = app(MailSettingsService::class);
        $service->save([
            PlatformSettingsService::MailMailer => 'graph',
            PlatformSettingsService::MailFromAddress => 'noreply@runtime.test',
            PlatformSettingsService::MailGraphTenantId => 'tenant-rt',
            PlatformSettingsService::MailGraphClientId => '33333333-3333-3333-3333-333333333333',
            PlatformSettingsService::MailGraphClientSecret => 'graph-pass',
        ]);
        $service->apply();

        $result = $service->sendTest('owner@runtime.test');

        $this->assertTrue($result['ok']);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'users/noreply%40runtime.test/sendMail'));
    }

    public function test_graph_secret_is_encrypted_at_rest(): void
    {
        app(MailSettingsService::class)->save([
            PlatformSettingsService::MailMailer => 'graph',
            PlatformSettingsService::MailGraphClientSecret => 'graph-pass',
        ]);

        $raw = PlatformSetting::query()->where('key', PlatformSettingsService::MailGraphClientSecret)->value('value');

        $this->assertNotSame('graph-pass', $raw);
        $this->assertSame('graph-pass', Crypt::decryptString($raw));
    }

    public function test_graph_failure_is_reported_by_send_test(): void
    {
        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['error_description' => 'Invalid client secret'], 401),
        ]);

        $service = app(MailSettingsService::class);
        $service->save([
            PlatformSettingsService::MailMailer => 'graph',
            PlatformSettingsService::MailFromAddress => 'noreply@runtime.test',
            PlatformSettingsService::MailGraphTenantId => 'tenant-rt',
            PlatformSettingsService::MailGraphClientId => '33333333-3333-3333-3333-333333333333',
            PlatformSettingsService::MailGraphClientSecret => 'bad',
        ]);

        $result = $service->sendTest('owner@runtime.test');

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('Invalid client secret', $result['message']);
    }

    public function test_unconfigured_reason_blocks_smtp_and_graph_until_they_are_set_up(): void
    {
        $service = app(MailSettingsService::class);

        $this->assertNotNull($service->unconfiguredReason('smtp'));
        $this->assertNotNull($service->unconfiguredReason('graph'));
        $this->assertNull($service->unconfiguredReason('log'));

        $service->save([
            PlatformSettingsService::MailHost => 'smtp.runtime.test',
            PlatformSettingsService::MailGraphTenantId => 'tenant-rt',
            PlatformSettingsService::MailGraphClientId => '33333333-3333-3333-3333-333333333333',
            PlatformSettingsService::MailGraphClientSecret => 'graph-pass',
        ]);

        $this->assertNull($service->unconfiguredReason('smtp'));
        $this->assertNull($service->unconfiguredReason('graph'));
    }

    public function test_partial_save_leaves_the_other_sections_untouched(): void
    {
        $service = app(MailSettingsService::class);
        $service->save($this->values());

        $service->save([PlatformSettingsService::MailGraphTenantId => 'tenant-rt']);

        $this->assertSame('smtp.runtime.test', $service->current()['host']);
        $this->assertSame('tenant-rt', $service->current()['graph_tenant_id']);
    }

    public function test_nothing_configured_keeps_the_default_mailer(): void
    {
        $default = config('mail.default');

        app(MailSettingsService::class)->apply();

        $this->assertSame($default, config('mail.default'));
    }
}
