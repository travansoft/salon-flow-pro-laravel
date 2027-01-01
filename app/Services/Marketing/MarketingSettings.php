<?php

namespace App\Services\Marketing;

use App\Services\PlatformSettingsService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Read side of the marketing settings. Values are cached until the next save,
 * and secrets stay encrypted in the cache.
 */
class MarketingSettings
{
    public const Prefix = 'mkt.';

    public const CacheKey = 'platform.marketing_settings';

    public const DefaultSyncTime = '06:00';

    public const Timezone = 'Asia/Kolkata';

    public function __construct(private PlatformSettingsService $settings) {}

    /** @return array<string, ?string> */
    public function stored(): array
    {
        try {
            return Cache::rememberForever(self::CacheKey, fn (): array => array_filter(
                $this->settings->all(),
                fn (string $key): bool => str_starts_with($key, self::Prefix),
                ARRAY_FILTER_USE_KEY,
            ));
        } catch (Throwable) {
            // Public pages must still render if the table or cache is not there yet.
            return [];
        }
    }

    public function forget(): void
    {
        Cache::forget(self::CacheKey);
    }

    public static function key(string $group, string $field): string
    {
        return self::Prefix."{$group}.{$field}";
    }

    public function enabled(string $group): bool
    {
        return ($this->stored()[self::key($group, 'enabled')] ?? null) === '1';
    }

    /** The saved value, whether or not its group is switched on. */
    public function saved(string $group, string $field): ?string
    {
        $value = $this->stored()[self::key($group, $field)] ?? null;

        return filled($value) ? $value : null;
    }

    /** The value only while its group is switched on. */
    public function value(string $group, string $field): ?string
    {
        return $this->enabled($group) ? $this->saved($group, $field) : null;
    }

    public function secret(string $group, string $field): ?string
    {
        $encrypted = $this->saved($group, $field);

        if ($encrypted === null) {
            return null;
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (DecryptException) {
            return null;
        }
    }

    /** @return ?array{client_email: string, private_key: string} */
    public function serviceAccount(): ?array
    {
        $json = $this->secret('sheet', 'service_account');

        return $json === null ? null : json_decode($json, true);
    }

    public function serviceAccountEmail(): ?string
    {
        return $this->saved('sheet', 'account_email');
    }

    /** @return array<int, int> */
    public function testSalonIds(): array
    {
        return $this->enabled('test_salons') ? $this->tickedTestSalonIds() : [];
    }

    /** @return array<int, int> */
    public function tickedTestSalonIds(): array
    {
        return array_map('intval', json_decode($this->saved('test_salons', 'salon_ids') ?? '[]', true) ?: []);
    }

    public function publicUrl(): string
    {
        return rtrim($this->value('website', 'public_url') ?? (string) config('app.url'), '/');
    }

    public function syncTime(): string
    {
        return $this->saved('sheet', 'sync_time') ?? self::DefaultSyncTime;
    }

    public function syncIsDue(): bool
    {
        return $this->enabled('sheet') && now(self::Timezone)->format('H:i') === $this->syncTime();
    }
}
