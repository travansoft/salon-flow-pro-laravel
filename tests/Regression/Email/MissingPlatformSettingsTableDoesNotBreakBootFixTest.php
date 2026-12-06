<?php

namespace Tests\Regression\Email;

use App\Services\MailSettingsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MissingPlatformSettingsTableDoesNotBreakBootFixTest extends TestCase
{
    public function test_apply_does_not_throw_when_platform_settings_table_is_missing(): void
    {
        Schema::dropIfExists('platform_settings');
        Cache::forget(MailSettingsService::CacheKey);
        $default = config('mail.default');

        app(MailSettingsService::class)->apply();

        $this->assertSame($default, config('mail.default'));
    }

    public function test_application_boots_without_the_table(): void
    {
        Schema::dropIfExists('platform_settings');
        Cache::forget(MailSettingsService::CacheKey);

        $this->refreshApplication();

        $this->assertNotNull(app(MailSettingsService::class));
    }
}
