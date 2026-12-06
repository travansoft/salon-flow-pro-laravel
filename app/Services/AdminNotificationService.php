<?php

namespace App\Services;

use App\Mail\SalonVerifiedAdminMail;
use App\Models\Tenant;
use Closure;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class AdminNotificationService
{
    public function __construct(private PlatformSettingsService $settings) {}

    /** @return array<int, string> */
    public static function parse(?string $raw): array
    {
        $emails = preg_split('/[\s,;]+/', mb_strtolower((string) $raw), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique($emails));
    }

    /** @return array<int, string> */
    public function recipients(): array
    {
        return self::parse($this->settings->get(PlatformSettingsService::NotifyEmails));
    }

    /** @param array<int, string> $emails */
    public function save(array $emails): void
    {
        $this->settings->setMany([PlatformSettingsService::NotifyEmails => implode(',', $emails)]);
    }

    public function salonVerified(Tenant $tenant): void
    {
        $this->send(fn (): Mailable => new SalonVerifiedAdminMail($tenant, route('superAdmin.tenants.show.byPath', $tenant)));
    }

    /** @param Closure(): Mailable $makeMail */
    private function send(Closure $makeMail): void
    {
        $recipients = $this->recipients();

        if ($recipients === []) {
            return;
        }

        try {
            Mail::to($recipients)->send($makeMail());
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
