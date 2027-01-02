<?php

namespace Tests\Unit\Marketing;

use App\Enums\SubscriptionStatus;
use App\Models\Tenant;
use App\Repositories\Contracts\CampaignVisitRepositoryInterface;
use App\Repositories\Contracts\PlatformAnalyticsRepositoryInterface;
use App\Services\Marketing\MarketingSettings;
use App\Services\Marketing\PostReport;
use Illuminate\Database\Eloquent\Collection;
use Mockery;
use Tests\TestCase;

class PostReportTest extends TestCase
{
    private function salon(?string $source, SubscriptionStatus $status, string $createdAt): Tenant
    {
        return (new Tenant)->forceFill([
            'utm_source' => $source, 'utm_campaign' => 'launch', 'utm_content' => 'post-1',
            'subscription_status' => $status, 'created_at' => $createdAt, 'has_bill' => true, 'has_payment' => false,
        ]);
    }

    public function test_it_joins_visits_and_signups_and_totals_each_post(): void
    {
        $settings = Mockery::mock(MarketingSettings::class);
        $settings->shouldReceive('testSalonIds')->once()->andReturn([9]);
        $visits = Mockery::mock(CampaignVisitRepositoryInterface::class);
        $visits->shouldReceive('dailyTotals')->once()->with('2027-01-01', '2027-01-31')->andReturn([
            ['date' => '2027-01-02', 'source' => 'facebook', 'campaign' => 'launch', 'content' => 'post-1', 'visits' => 4],
            ['date' => '2027-01-03', 'source' => 'facebook', 'campaign' => 'launch', 'content' => 'post-1', 'visits' => 6],
        ]);
        $analytics = Mockery::mock(PlatformAnalyticsRepositoryInterface::class);
        $analytics->shouldReceive('signupsForExport')->once()->with([9])->andReturn(new Collection([
            $this->salon('facebook', SubscriptionStatus::Active, '2027-01-02 10:00:00'),
            $this->salon('facebook', SubscriptionStatus::PendingVerification, '2027-01-02 11:00:00'),
            $this->salon(null, SubscriptionStatus::Active, '2027-01-02 12:00:00'),
            $this->salon('facebook', SubscriptionStatus::Active, '2026-12-01 10:00:00'),
        ]));
        $report = new PostReport($settings, $visits, $analytics);

        $rows = $report->rows('2027-01-01', '2027-01-31');

        $this->assertSame(['2027-01-03', '2027-01-02'], array_column($rows, 'date'));
        $this->assertSame(
            [['source' => 'facebook', 'campaign' => 'launch', 'content' => 'post-1', 'visits' => 10, 'registered' => 2, 'verified' => 1, 'first_bill' => 2, 'paid' => 0]],
            $report->totalsByPost($rows),
        );
    }
}
