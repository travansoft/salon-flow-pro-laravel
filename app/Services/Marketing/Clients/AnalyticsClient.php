<?php

namespace App\Services\Marketing\Clients;

/** @see https://developers.google.com/analytics/devguides/reporting/data/v1/rest/v1beta/properties/runReport */
class AnalyticsClient
{
    private const PageSize = 10000;

    public function __construct(private GoogleApi $google) {}

    /**
     * Each returned row holds the dimension values followed by the metric values.
     *
     * @param  array<int, string>  $dimensions
     * @param  array<int, string>  $metrics
     * @return array<int, array<int, string>>
     */
    public function report(string $propertyId, string $from, string $to, array $dimensions, array $metrics, int $limit = self::PageSize): array
    {
        $rows = [];
        $offset = 0;

        do {
            $response = $this->google->send('POST', "https://analyticsdata.googleapis.com/v1beta/properties/{$propertyId}:runReport", GoogleApi::AnalyticsScope, [
                'dateRanges' => [['startDate' => $from, 'endDate' => $to]],
                'dimensions' => array_map(fn (string $name): array => ['name' => $name], $dimensions),
                'metrics' => array_map(fn (string $name): array => ['name' => $name], $metrics),
                'limit' => (string) $limit,
                'offset' => (string) $offset,
            ]);

            foreach ($response['rows'] ?? [] as $row) {
                $rows[] = array_column([...$row['dimensionValues'] ?? [], ...$row['metricValues'] ?? []], 'value');
            }

            $offset += $limit;
        } while ($limit === self::PageSize && $offset < ($response['rowCount'] ?? 0));

        return $rows;
    }
}
