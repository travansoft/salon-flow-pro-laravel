<?php

namespace App\Services\SuperAdmin;

use App\Models\Tenant;
use App\Repositories\Contracts\PlatformAnalyticsRepositoryInterface;
use App\Services\Formatter;
use App\Services\PlanPricing;
use Illuminate\Support\Carbon;

class PlatformDashboardService
{
    private const TrialWarningDays = 7;

    private const ListSize = 8;

    public function __construct(
        private PlatformAnalyticsRepositoryInterface $analytics,
        private PlanPricing $pricing,
    ) {}

    /**
     * @param  array{0: Carbon, 1: Carbon}  $range
     * @param  array{0: Carbon, 1: Carbon}  $previous
     * @return array<string, mixed>
     */
    public function summary(array $range, array $previous): array
    {
        [$from, $to] = $range;
        [$previousFrom, $previousTo] = $previous;

        $statusCounts = $this->analytics->tenantStatusCounts();
        $mrr = $this->monthlyRecurringRevenue();

        $revenue = $this->analytics->revenueTotal($from, $to);
        $signups = $this->analytics->signupCount($from, $to);
        $verified = $this->analytics->verifiedSignupCount($from, $to);
        $converted = $this->analytics->convertedSignupCount($from, $to);
        $payingTenants = $this->analytics->payingTenantCount($from, $to);

        return [
            'from' => $from,
            'to' => $to,
            'totalTenants' => array_sum($statusCounts),
            'statusCounts' => $statusCounts,
            'mrr' => $mrr['total'],
            'arr' => round($mrr['total'] * 12, 2),
            'mrrByPlan' => $mrr['byPlan'],
            'payingSubscribers' => $mrr['subscribers'],
            'arpa' => $mrr['subscribers'] > 0 ? round($mrr['total'] / $mrr['subscribers'], 2) : 0.0,
            'revenue' => $revenue,
            'revenueChange' => $this->percentChange($revenue, $this->analytics->revenueTotal($previousFrom, $previousTo)),
            'payingTenants' => $payingTenants,
            'signups' => $signups,
            'signupsChange' => $this->percentChange($signups, $this->analytics->signupCount($previousFrom, $previousTo)),
            'funnel' => [
                ['label' => 'Signed up', 'count' => $signups],
                ['label' => 'Email verified', 'count' => $verified],
                ['label' => 'Paid', 'count' => $converted],
            ],
            'conversionRate' => $signups > 0 ? round($converted / $signups * 100, 1) : null,
            'signupModes' => $this->analytics->signupModeCounts($from, $to),
            'signupPoints' => $this->signupPoints($from, $to),
            'revenuePoints' => $this->revenuePoints(),
            'revenueByPlan' => $this->analytics->revenueByPlan($from, $to),
            'revenueByMethod' => $this->analytics->revenueByMethod($from, $to),
            'gatewayOutcomes' => $this->analytics->gatewayOutcomeCounts($from, $to),
            'topPayers' => $this->analytics->topPayers($from, $to, self::ListSize),
            'expiringTrials' => $this->analytics->trialsEndingBetween(now(), now()->addDays(self::TrialWarningDays), self::ListSize),
            'lapsedTenants' => $this->analytics->lapsedTenants(self::ListSize),
            'recentSignups' => $this->analytics->recentSignups(self::ListSize),
        ];
    }

    /** @return array{total: float, subscribers: int, byPlan: array<string, array{plan_id: int, name: string, mrr: float, count: int}>} */
    private function monthlyRecurringRevenue(): array
    {
        $byPlan = [];
        $subscribers = $this->analytics->activeSubscribers();

        $subscribers->each(function (Tenant $tenant) use (&$byPlan): void {
            $monthly = $this->pricing->amountFor($tenant->plan, $tenant->billing_period ?? PlanPricing::Monthly, $tenant)['monthly_equivalent'];

            $entry = $byPlan[$tenant->plan_id] ?? ['plan_id' => $tenant->plan_id, 'name' => $tenant->plan->name, 'mrr' => 0.0, 'count' => 0];
            $entry['mrr'] = round($entry['mrr'] + $monthly, 2);
            $entry['count']++;

            $byPlan[$tenant->plan_id] = $entry;
        });

        return [
            'total' => round(array_sum(array_column($byPlan, 'mrr')), 2),
            'subscribers' => $subscribers->count(),
            'byPlan' => $byPlan,
        ];
    }

    /** @return array<int, array{label: string, value: int, display: string, title: string, url: ?string}> */
    private function signupPoints(Carbon $from, Carbon $to): array
    {
        $byDay = $this->analytics->signupsByDay($from, $to);
        $days = (int) $from->diffInDays($to->copy()->startOfDay()) + 1;
        $bucketDays = $days > 31 ? 7 : 1;
        $points = [];

        for ($offset = 0; $offset < $days; $offset += $bucketDays) {
            $start = $from->copy()->addDays($offset);
            $count = 0;

            for ($step = 0; $step < $bucketDays && $offset + $step < $days; $step++) {
                $count += $byDay[$start->copy()->addDays($step)->toDateString()] ?? 0;
            }

            $points[] = [
                'label' => $start->format('d M'),
                'value' => $count,
                'display' => (string) $count,
                'title' => "{$count} signups from {$start->format('d M Y')}",
                'url' => null,
            ];
        }

        return $points;
    }

    /** @return array<int, array{label: string, value: float, display: string, title: string, month: string}> */
    private function revenuePoints(): array
    {
        $start = now()->startOfMonth()->subMonths(11);
        $byMonth = $this->analytics->revenueByMonth($start, now());
        $points = [];

        for ($index = 0; $index < 12; $index++) {
            $month = $start->copy()->addMonths($index);
            $amount = $byMonth[$month->format('Y-m')] ?? 0.0;

            $points[] = [
                'label' => $month->format('M'),
                'value' => $amount,
                'display' => $amount >= 1000 ? round($amount / 1000, 1).'k' : (string) round($amount),
                'title' => "{$month->format('M Y')}: ".Formatter::money($amount),
                'month' => $month->format('Y-m'),
            ];
        }

        return $points;
    }

    private function percentChange(float|int $current, float|int $previous): ?float
    {
        if ($previous == 0) {
            return null;
        }

        return round(($current - $previous) / $previous * 100, 1);
    }
}
