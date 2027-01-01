<?php

namespace Tests\Unit\Marketing;

use App\Services\Marketing\MarketingSettings;
use App\Services\PlatformSettingsService;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class MarketingSettingsTest extends TestCase
{
    /** @param array<string, ?string> $stored */
    private function settingsWith(array $stored): MarketingSettings
    {
        $platform = Mockery::mock(PlatformSettingsService::class);
        $platform->shouldReceive('all')->once()->andReturn($stored);

        return new MarketingSettings($platform);
    }

    public function test_values_are_read_once_and_cached(): void
    {
        $settings = $this->settingsWith(['mkt.ga4.enabled' => '1', 'mkt.ga4.measurement_id' => 'G-1234', 'trial_days' => '5']);

        $this->assertSame('G-1234', $settings->value('ga4', 'measurement_id'));
        $this->assertArrayNotHasKey('trial_days', $settings->stored());
    }

    public function test_sync_is_due_only_at_the_set_time_in_india_while_switched_on(): void
    {
        $this->travelTo(now('Asia/Kolkata')->setTime(6, 0));

        $this->assertTrue($this->settingsWith(['mkt.sheet.enabled' => '1'])->syncIsDue());
    }

    public function test_sync_is_not_due_while_switched_off(): void
    {
        $this->travelTo(now('Asia/Kolkata')->setTime(6, 0));

        $this->assertFalse($this->settingsWith([])->syncIsDue());
    }

    public function test_an_unavailable_store_reads_as_empty(): void
    {
        $platform = Mockery::mock(PlatformSettingsService::class);
        $platform->shouldReceive('all')->andThrow(new RuntimeException('no table'));

        $this->assertNull((new MarketingSettings($platform))->value('ga4', 'measurement_id'));
    }

    public function test_public_url_falls_back_to_the_app_url(): void
    {
        config(['app.url' => 'https://example.test/']);

        $this->assertSame('https://example.test', $this->settingsWith([])->publicUrl());
    }
}
