<?php

namespace App\Services\SuperAdmin;

use App\Services\MailSettingsService;
use App\Services\PlatformSettingsService;

class EmailSettingsService
{
    private const LoggedFields = [
        'mailer' => PlatformSettingsService::MailMailer,
        'host' => PlatformSettingsService::MailHost,
        'port' => PlatformSettingsService::MailPort,
        'encryption' => PlatformSettingsService::MailEncryption,
        'username' => PlatformSettingsService::MailUsername,
        'from_address' => PlatformSettingsService::MailFromAddress,
        'from_name' => PlatformSettingsService::MailFromName,
        'graph_tenant_id' => PlatformSettingsService::MailGraphTenantId,
        'graph_client_id' => PlatformSettingsService::MailGraphClientId,
    ];

    public function __construct(
        private MailSettingsService $mailSettings,
        private SuperAdminActivityLogger $activityLogger,
    ) {}

    /** @return array<string, mixed> */
    public function current(): array
    {
        return $this->mailSettings->current();
    }

    /** @param array<string, ?string> $values */
    public function save(array $values): void
    {
        $before = $this->mailSettings->current();
        $passwordChanged = filled($values[PlatformSettingsService::MailPassword] ?? null);
        $graphSecretChanged = filled($values[PlatformSettingsService::MailGraphClientSecret] ?? null);

        $this->mailSettings->save($values);

        $after = $this->mailSettings->current();
        $changes = [];

        foreach (self::LoggedFields as $field => $key) {
            if (($before[$field] ?? null) !== ($after[$field] ?? null)) {
                $changes[] = $field;
            }
        }

        if ($passwordChanged) {
            $changes[] = 'password';
        }

        if ($graphSecretChanged) {
            $changes[] = 'graph_client_secret';
        }

        $summary = $changes === [] ? 'no changes' : implode(', ', $changes);

        $this->activityLogger->log('email_settings.updated', "Updated email settings: {$summary}");
    }

    /** @return array{ok: bool, message: string} */
    public function sendTest(string $recipient): array
    {
        $result = $this->mailSettings->sendTest($recipient);

        $outcome = $result['ok'] ? 'succeeded' : 'failed';

        $this->activityLogger->log('email_settings.tested', "Sent test email to {$recipient}: {$outcome}");

        return $result;
    }
}
