<?php

namespace Tests\Concerns;

use App\Services\Marketing\MarketingSettings;
use App\Services\PlatformSettingsService;
use Illuminate\Testing\TestResponse;

trait OpensCampaignLinks
{
    private const Browser = 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0 Mobile Safari/537.36';

    /** @var array<string, string> */
    private array $post = [
        'utm_source' => 'facebook-group',
        'utm_medium' => 'social',
        'utm_campaign' => 'launch-jan-2027',
        'utm_content' => 'owner-kerala-parlour-owners-post-1',
    ];

    private function switchVisitCount(bool $on): void
    {
        app(PlatformSettingsService::class)->setMany(['mkt.visit_count.enabled' => $on ? '1' : '0']);
        app(MarketingSettings::class)->forget();
    }

    /**
     * @param  array<string, mixed>  $tags
     * @param  array<string, string>  $headers
     */
    private function openLink(array $tags, array $headers = [], string $route = 'landing'): TestResponse
    {
        return $this->withHeaders(['User-Agent' => self::Browser, ...$headers])->get(route($route, $tags));
    }
}
