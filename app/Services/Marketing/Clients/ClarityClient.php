<?php

namespace App\Services\Marketing\Clients;

use App\Exceptions\MarketingApiException;
use Illuminate\Support\Facades\Http;

/**
 * Covers the last 24 hours and allows only 10 calls a day per project.
 *
 * @see https://learn.microsoft.com/en-us/clarity/setup-and-installation/clarity-data-export-api
 */
class ClarityClient
{
    private const Url = 'https://www.clarity.ms/export-data/api/v1/project-live-insights';

    /** @return array{sessions: int|float|string, scroll_depth: int|float|string, rage_clicks: int|float|string, dead_clicks: int|float|string} */
    public function lastDay(string $token): array
    {
        $response = Http::withToken($token)->timeout(30)->acceptJson()->get(self::Url, ['numOfDays' => 1]);

        if ($response->failed()) {
            throw new MarketingApiException(match ($response->status()) {
                401, 403 => 'Clarity refused the token.',
                429 => 'Clarity allows 10 requests a day and today\'s are used up.',
                default => "Clarity answered {$response->status()}.",
            });
        }

        $metrics = [];

        foreach ($response->json() ?? [] as $metric) {
            $name = strtolower(str_replace(' ', '', (string) ($metric['metricName'] ?? '')));
            $metrics[$name] = $metric['information'][0] ?? [];
        }

        if (! isset($metrics['traffic']['totalSessionCount'])) {
            throw new MarketingApiException('Clarity answered in a format this app does not recognise.');
        }

        return [
            'sessions' => $this->number($metrics['traffic']['totalSessionCount']),
            'scroll_depth' => $this->number($metrics['scrolldepth']['averageScrollDepth'] ?? ''),
            'rage_clicks' => $this->number($metrics['rageclickcount']['subTotal'] ?? ''),
            'dead_clicks' => $this->number($metrics['deadclickcount']['subTotal'] ?? ''),
        ];
    }

    private function number(mixed $value): int|float|string
    {
        return is_numeric($value) ? $value + 0 : '';
    }
}
