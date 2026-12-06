<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

class MailSettingsService
{
    public const MailerSmtp = 'smtp';

    public const MailerLog = 'log';

    public const MailerGraph = 'graph';

    public const CacheKey = 'platform.mail_settings';

    private const CacheSeconds = 60;

    public function __construct(private PlatformSettingsService $settings) {}

    /**
     * Pure mapping from saved settings to Laravel config keys.
     *
     * @param  array<string, ?string>  $stored  raw platform settings, password still encrypted
     * @return array<string, mixed>
     */
    public function configFor(array $stored): array
    {
        $mailer = $stored[PlatformSettingsService::MailMailer] ?? null;

        if (! in_array($mailer, [self::MailerSmtp, self::MailerLog, self::MailerGraph], true)) {
            return [];
        }

        $config = [];

        $fromAddress = $stored[PlatformSettingsService::MailFromAddress] ?? null;

        if (filled($fromAddress)) {
            $config['mail.from.address'] = $fromAddress;
        }

        $fromName = $stored[PlatformSettingsService::MailFromName] ?? null;

        if (filled($fromName)) {
            $config['mail.from.name'] = $fromName;
        }

        if ($mailer === self::MailerLog) {
            $config['mail.default'] = 'log';

            return $config;
        }

        if ($mailer === self::MailerGraph) {
            $config['mail.default'] = 'graph';
            $config['mail.mailers.graph.transport'] = 'graph';
            $config['mail.mailers.graph.tenant_id'] = $stored[PlatformSettingsService::MailGraphTenantId] ?? null;
            $config['mail.mailers.graph.client_id'] = $stored[PlatformSettingsService::MailGraphClientId] ?? null;
            $config['mail.mailers.graph.client_secret'] = $this->decryptPassword($stored[PlatformSettingsService::MailGraphClientSecret] ?? null);
            $config['mail.mailers.graph.sender'] = $fromAddress;

            return $config;
        }

        $encryption = $stored[PlatformSettingsService::MailEncryption] ?? 'none';

        $config['mail.default'] = 'smtp';
        $config['mail.mailers.smtp.transport'] = 'smtp';
        $config['mail.mailers.smtp.url'] = null;
        $config['mail.mailers.smtp.host'] = $stored[PlatformSettingsService::MailHost] ?? null;
        $config['mail.mailers.smtp.port'] = (int) ($stored[PlatformSettingsService::MailPort] ?? 587);
        $config['mail.mailers.smtp.scheme'] = $encryption === 'ssl' ? 'smtps' : 'smtp';
        $config['mail.mailers.smtp.auto_tls'] = $encryption === 'tls';
        $config['mail.mailers.smtp.username'] = filled($stored[PlatformSettingsService::MailUsername] ?? null)
            ? $stored[PlatformSettingsService::MailUsername]
            : null;
        $config['mail.mailers.smtp.password'] = $this->decryptPassword($stored[PlatformSettingsService::MailPassword] ?? null);

        return $config;
    }

    /**
     * Applies the saved configuration, if any, to the running app. Never throws:
     * a missing table or unreachable store leaves the .env defaults in place.
     */
    public function apply(): void
    {
        try {
            $config = $this->configFor($this->stored());

            if ($config === []) {
                return;
            }

            config($config);

            Mail::purge();
        } catch (Throwable) {
            return;
        }
    }

    /** @return array<string, ?string> */
    public function stored(): array
    {
        $cached = Cache::get(self::CacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        if (! Schema::hasTable('platform_settings')) {
            return [];
        }

        $stored = array_filter(
            $this->settings->all(),
            fn (string $key): bool => str_starts_with($key, 'mail_'),
            ARRAY_FILTER_USE_KEY,
        );

        Cache::put(self::CacheKey, $stored, self::CacheSeconds);

        return $stored;
    }

    public function forget(): void
    {
        Cache::forget(self::CacheKey);
    }

    /**
     * @return array{
     *     mailer: ?string,
     *     host: ?string,
     *     port: ?string,
     *     encryption: string,
     *     username: ?string,
     *     password_saved: bool,
     *     from_address: ?string,
     *     from_name: ?string,
     *     graph_tenant_id: ?string,
     *     graph_client_id: ?string,
     *     graph_secret_saved: bool,
     * }
     */
    public function current(): array
    {
        $this->forget();
        $stored = $this->stored();

        return [
            'mailer' => $stored[PlatformSettingsService::MailMailer] ?? null,
            'host' => $stored[PlatformSettingsService::MailHost] ?? null,
            'port' => $stored[PlatformSettingsService::MailPort] ?? '587',
            'encryption' => $stored[PlatformSettingsService::MailEncryption] ?? 'tls',
            'username' => $stored[PlatformSettingsService::MailUsername] ?? null,
            'password_saved' => filled($stored[PlatformSettingsService::MailPassword] ?? null),
            'from_address' => $stored[PlatformSettingsService::MailFromAddress] ?? null,
            'from_name' => $stored[PlatformSettingsService::MailFromName] ?? null,
            'graph_tenant_id' => $stored[PlatformSettingsService::MailGraphTenantId] ?? null,
            'graph_client_id' => $stored[PlatformSettingsService::MailGraphClientId] ?? null,
            'graph_secret_saved' => filled($stored[PlatformSettingsService::MailGraphClientSecret] ?? null),
        ];
    }

    public function unconfiguredReason(string $mailer): ?string
    {
        $current = $this->current();

        if ($mailer === self::MailerSmtp && blank($current['host'])) {
            return 'Set up the SMTP settings before making SMTP the active mailer.';
        }

        if ($mailer === self::MailerGraph && (blank($current['graph_tenant_id']) || blank($current['graph_client_id']) || ! $current['graph_secret_saved'])) {
            return 'Set up the Microsoft 365 settings before making it the active mailer.';
        }

        return null;
    }

    /** @param array<string, ?string> $values new secrets are plain text, blank keeps the saved one */
    public function save(array $values): void
    {
        foreach ([PlatformSettingsService::MailPassword, PlatformSettingsService::MailGraphClientSecret] as $secretKey) {
            $secret = $values[$secretKey] ?? null;

            if (filled($secret)) {
                $values[$secretKey] = Crypt::encryptString($secret);

                continue;
            }

            unset($values[$secretKey]);
        }

        $this->settings->setMany($values);

        $this->forget();
    }

    /** @return array{ok: bool, message: string} */
    public function sendTest(string $recipient): array
    {
        $this->forget();

        try {
            $config = $this->configFor($this->stored());

            if ($config !== []) {
                config($config);
            }

            Mail::purge();

            Mail::raw('This is a test email from your Trava Salon platform. Your email settings work.', function ($message) use ($recipient): void {
                $message->to($recipient)->subject('Trava Salon test email');
            });
        } catch (Throwable $exception) {
            return ['ok' => false, 'message' => $exception->getMessage()];
        }

        return ['ok' => true, 'message' => "Test email sent to {$recipient}."];
    }

    private function decryptPassword(?string $encrypted): ?string
    {
        if (blank($encrypted)) {
            return null;
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (DecryptException) {
            return null;
        }
    }
}
