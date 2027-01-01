<?php

namespace App\Services\Marketing\Clients;

/** @see https://developers.google.com/webmaster-tools/v1/searchanalytics/query */
class SearchConsoleClient
{
    private const PageSize = 25000;

    public function __construct(private GoogleApi $google) {}

    /** @return array<int, array{keys: array<int, string>, clicks: float, impressions: float, position: float}> */
    public function query(string $property, string $from, string $to, int $limit = self::PageSize): array
    {
        $url = 'https://www.googleapis.com/webmasters/v3/sites/'.rawurlencode($property).'/searchAnalytics/query';
        $rows = [];
        $start = 0;

        do {
            $page = $this->google->send('POST', $url, GoogleApi::SearchConsoleScope, [
                'startDate' => $from,
                'endDate' => $to,
                'dimensions' => ['date', 'query', 'page'],
                // Includes the most recent days, which are corrected by later runs.
                'dataState' => 'all',
                'rowLimit' => $limit,
                'startRow' => $start,
            ])['rows'] ?? [];

            array_push($rows, ...$page);
            $start += $limit;
        } while ($limit === self::PageSize && count($page) === $limit);

        return $rows;
    }
}
