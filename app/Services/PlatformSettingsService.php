<?php

namespace App\Services;

use App\Repositories\Contracts\PlatformSettingRepositoryInterface;

class PlatformSettingsService
{
    public const TrialDays = 'trial_days';

    public const DefaultTrialDays = 14;

    public const TrialPlanSlug = 'trial_plan_slug';

    public const MailMailer = 'mail_mailer';

    public const MailHost = 'mail_host';

    public const MailPort = 'mail_port';

    public const MailEncryption = 'mail_encryption';

    public const MailUsername = 'mail_username';

    public const MailPassword = 'mail_password';

    public const MailFromAddress = 'mail_from_address';

    public const MailFromName = 'mail_from_name';

    public const NotifyEmails = 'notify_emails';

    public const MailGraphTenantId = 'mail_graph_tenant_id';

    public const MailGraphClientId = 'mail_graph_client_id';

    public const MailGraphClientSecret = 'mail_graph_client_secret';

    public function __construct(private PlatformSettingRepositoryInterface $settings) {}

    public function get(string $key, ?string $default = null): ?string
    {
        return $this->settings->get($key) ?? $default;
    }

    /** @return array<string, ?string> */
    public function all(): array
    {
        return $this->settings->all();
    }

    /** @param array<string, mixed> $values */
    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            $this->settings->set($key, $value === null ? null : (string) $value);
        }
    }

    public function trialDays(): int
    {
        return (int) $this->get(self::TrialDays, (string) self::DefaultTrialDays);
    }

    public function trialPlanSlug(): string
    {
        return $this->get(self::TrialPlanSlug, 'growth');
    }
}
