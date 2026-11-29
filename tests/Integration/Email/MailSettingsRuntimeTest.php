<?php

namespace Tests\Integration\Email;

use App\Models\PlatformSetting;
use App\Services\MailSettingsService;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Facades\Crypt;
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

    public function test_nothing_configured_keeps_the_default_mailer(): void
    {
        $default = config('mail.default');

        app(MailSettingsService::class)->apply();

        $this->assertSame($default, config('mail.default'));
    }
}
