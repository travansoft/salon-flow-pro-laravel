<?php

namespace App\Services\Marketing;

use App\Http\Middleware\CaptureSignupSource;
use App\Repositories\Contracts\CampaignVisitRepositoryInterface;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Http\Request;

/**
 * Counts how often each campaign link is opened. Request headers are only
 * checked to leave some requests out; nothing about the visitor is kept.
 */
class CampaignVisitCounter
{
    public const NewTagLimit = 100;

    public const RowLimit = 500;

    private const TagPattern = '/\A[a-z0-9-]{1,80}\z/';

    private const RobotPattern = '~(?<!cu)bot\b|crawl|spider|slurp|preview|facebookexternalhit|facebookcatalog|meta-external|whatsapp|bingbot|googlebot|adsbot|googleother|google-inspectiontool|google-read-aloud|mediapartners|apis-google|feedfetcher|slack-imgproxy|embedly|lighthouse|headless|pingdom|uptime|monitor|curl/|wget/|python|go-http-client|okhttp|axios|node-fetch|java/|postman~i';

    public function __construct(
        private MarketingSettings $settings,
        private CampaignVisitRepositoryInterface $visits,
        private Auth $auth,
    ) {}

    public function count(Request $request): void
    {
        // HEAD requests reach GET routes, so the real method is checked.
        if (! $request->isMethod('GET')) {
            return;
        }

        $tags = $this->tags($request);

        if ($tags === null || ! $this->settings->enabled('visit_count')) {
            return;
        }

        if ($this->isRobot($request) || $this->isPrefetch($request) || $this->isFromThisSite($request)) {
            return;
        }

        if ($this->auth->guard('web')->check() || $this->auth->guard('super_admin')->check()) {
            return;
        }

        $this->visits->record(now(MarketingSettings::Timezone)->toDateString(), $tags, self::NewTagLimit, self::RowLimit);
    }

    /** @return ?array{utm_source: string, utm_medium: string, utm_campaign: string, utm_content: string} */
    private function tags(Request $request): ?array
    {
        $tags = [];

        foreach (CaptureSignupSource::Keys as $key) {
            $value = $request->query($key) ?? '';

            if ($value !== '' && (! is_string($value) || preg_match(self::TagPattern, $value) !== 1)) {
                return null;
            }

            $tags[$key] = $value;
        }

        return $tags['utm_source'] === '' ? null : $tags;
    }

    private function isRobot(Request $request): bool
    {
        $agent = (string) $request->userAgent();

        return $agent === '' || preg_match(self::RobotPattern, $agent) === 1;
    }

    private function isPrefetch(Request $request): bool
    {
        $purpose = "{$request->header('Sec-Purpose')} {$request->header('Purpose')} {$request->header('X-Moz')}";

        return str_contains($purpose, 'prefetch');
    }

    /** The tags are added again to links inside the site, which is not a second opening of the post. */
    private function isFromThisSite(Request $request): bool
    {
        if ($request->header('Sec-Fetch-Site') === 'same-origin') {
            return true;
        }

        return parse_url((string) $request->header('Referer'), PHP_URL_HOST) === $request->getHost();
    }
}
