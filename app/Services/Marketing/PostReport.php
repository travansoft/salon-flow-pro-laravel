<?php

namespace App\Services\Marketing;

use App\Enums\SubscriptionStatus;
use App\Models\Tenant;
use App\Repositories\Contracts\CampaignVisitRepositoryInterface;
use App\Repositories\Contracts\PlatformAnalyticsRepositoryInterface;

/**
 * Link visits and sign-ups for each promotion post. A salon counts on the day
 * it registered, whenever it later verified, billed or paid.
 */
class PostReport
{
    private const Counts = ['visits', 'registered', 'verified', 'first_bill', 'paid'];

    public function __construct(
        private MarketingSettings $settings,
        private CampaignVisitRepositoryInterface $visits,
        private PlatformAnalyticsRepositoryInterface $platformAnalytics,
    ) {}

    /** @return array{registered: int, verified: int, first_bill: int, paid: int} */
    public static function funnel(Tenant $salon): array
    {
        return [
            'registered' => 1,
            'verified' => (int) ($salon->subscription_status !== SubscriptionStatus::PendingVerification),
            'first_bill' => (int) $salon->has_bill,
            'paid' => (int) $salon->has_payment,
        ];
    }

    /** @return array<int, array{date: string, source: string, campaign: string, content: string, visits: int, registered: int, verified: int, first_bill: int, paid: int}> */
    public function rows(?string $from = null, ?string $to = null): array
    {
        $rows = [];

        foreach ($this->visits->dailyTotals($from, $to) as $visit) {
            $this->add($rows, ['date' => $visit['date'], 'source' => $visit['source'], 'campaign' => $visit['campaign'], 'content' => $visit['content']], ['visits' => $visit['visits']]);
        }

        foreach ($this->platformAnalytics->signupsForExport($this->settings->testSalonIds()) as $salon) {
            $date = $salon->created_at->timezone(MarketingSettings::Timezone)->toDateString();

            if ($salon->utm_source === null || ($from !== null && $date < $from) || ($to !== null && $date > $to)) {
                continue;
            }

            $this->add($rows, ['date' => $date, 'source' => $salon->utm_source, 'campaign' => $salon->utm_campaign ?? '', 'content' => $salon->utm_content ?? ''], self::funnel($salon));
        }

        krsort($rows);

        return array_values($rows);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array{source: string, campaign: string, content: string, visits: int, registered: int, verified: int, first_bill: int, paid: int}>
     */
    public function totalsByPost(array $rows): array
    {
        $totals = [];

        foreach ($rows as $row) {
            $this->add($totals, ['source' => $row['source'], 'campaign' => $row['campaign'], 'content' => $row['content']], array_intersect_key($row, array_flip(self::Counts)));
        }

        usort($totals, fn (array $a, array $b): int => [$b['registered'], $b['visits']] <=> [$a['registered'], $a['visits']]);

        return $totals;
    }

    /**
     * @param  array<string, array<string, mixed>>  $rows
     * @param  array<string, string>  $labels
     * @param  array<string, int>  $counts
     */
    private function add(array &$rows, array $labels, array $counts): void
    {
        $key = implode('|', $labels);

        $rows[$key] ??= [...$labels, ...array_fill_keys(self::Counts, 0)];

        foreach ($counts as $name => $count) {
            $rows[$key][$name] += $count;
        }
    }
}
