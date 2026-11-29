<?php

namespace App\Services\SuperAdmin;

use App\Services\PlatformSettingsService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class SubscriptionSettingsService
{
    private const QrDirectory = 'platform';

    private const PlainLogged = [
        PlatformSettingsService::TrialDays,
        PlatformSettingsService::TrialPlanSlug,
        PlatformSettingsService::UpiEnabled,
        PlatformSettingsService::BankEnabled,
    ];

    private const Keys = [
        PlatformSettingsService::TrialDays,
        PlatformSettingsService::TrialPlanSlug,
        PlatformSettingsService::UpiId,
        PlatformSettingsService::UpiQrPath,
        PlatformSettingsService::UpiEnabled,
        PlatformSettingsService::BankEnabled,
        PlatformSettingsService::BankHolder,
        PlatformSettingsService::BankAccountNumber,
        PlatformSettingsService::BankIfsc,
        PlatformSettingsService::BankName,
        PlatformSettingsService::BankBranch,
        PlatformSettingsService::BankAccountType,
        PlatformSettingsService::PaymentNote,
    ];

    public function __construct(
        private PlatformSettingsService $settings,
        private SuperAdminActivityLogger $activityLogger,
    ) {}

    /** @return array<string, ?string> */
    public function current(): array
    {
        $current = [];

        foreach (self::Keys as $key) {
            $current[$key] = $this->settings->get($key);
        }

        $current[PlatformSettingsService::TrialDays] ??= (string) PlatformSettingsService::DefaultTrialDays;
        $current[PlatformSettingsService::TrialPlanSlug] = $this->settings->trialPlanSlug();

        return $current;
    }

    /** @param array<string, mixed> $values */
    public function save(array $values, ?UploadedFile $qr, bool $removeQr): void
    {
        $before = $this->current();

        if ($qr !== null) {
            $values[PlatformSettingsService::UpiQrPath] = $this->replaceQr($before[PlatformSettingsService::UpiQrPath], $qr);
        }

        if ($qr === null && $removeQr) {
            $this->deleteQr($before[PlatformSettingsService::UpiQrPath]);
            $values[PlatformSettingsService::UpiQrPath] = null;
        }

        $this->settings->setMany($values);

        $this->logChanges($before, $this->current());
    }

    private function replaceQr(?string $oldPath, UploadedFile $file): string
    {
        $this->deleteQr($oldPath);

        return $file->storeAs(self::QrDirectory, 'upi-qr-'.now()->timestamp.'.'.$file->extension(), 'public');
    }

    private function deleteQr(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * @param  array<string, ?string>  $before
     * @param  array<string, ?string>  $after
     */
    private function logChanges(array $before, array $after): void
    {
        $changes = [];

        foreach ($after as $key => $value) {
            if (($before[$key] ?? null) === $value) {
                continue;
            }

            $changes[] = in_array($key, self::PlainLogged, true)
                ? "{$key} ".($before[$key] ?? 'none').' -> '.($value ?? 'none')
                : $key;
        }

        $summary = $changes === [] ? 'no changes' : implode(', ', $changes);

        $this->activityLogger->log('subscription_settings.updated', "Updated subscription & payment settings: {$summary}");
    }
}
