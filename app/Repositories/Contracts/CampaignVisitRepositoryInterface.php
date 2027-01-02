<?php

namespace App\Repositories\Contracts;

interface CampaignVisitRepositoryInterface
{
    /**
     * Adds one to the day's total for these tags, unless that would create a
     * row beyond either limit.
     *
     * @param  array{utm_source: string, utm_medium: string, utm_campaign: string, utm_content: string}  $tags
     */
    public function record(string $date, array $tags, int $newTagLimit, int $rowLimit): void;

    /**
     * Totals by date, source, campaign and content, with media added together.
     *
     * @return array<int, array{date: string, source: string, campaign: string, content: string, visits: int}>
     */
    public function dailyTotals(?string $from, ?string $to): array;
}
