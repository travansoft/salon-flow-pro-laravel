<?php

namespace Tests\Unit\Marketing;

use App\Repositories\Contracts\CampaignVisitRepositoryInterface;
use App\Services\Marketing\CampaignVisitCounter;
use App\Services\Marketing\MarketingSettings;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class CampaignVisitCounterTest extends TestCase
{
    public function test_it_records_the_tags_for_the_india_date_with_both_limits(): void
    {
        $this->travelTo('2027-01-02 23:00:00 UTC');
        $settings = Mockery::mock(MarketingSettings::class);
        $settings->shouldReceive('enabled')->with('visit_count')->andReturnTrue();
        $guard = Mockery::mock(Guard::class);
        $guard->shouldReceive('check')->andReturnFalse();
        $auth = Mockery::mock(Auth::class);
        $auth->shouldReceive('guard')->andReturn($guard);
        $visits = Mockery::mock(CampaignVisitRepositoryInterface::class);
        $visits->shouldReceive('record')->once()->with(
            '2027-01-03',
            ['utm_source' => 'email', 'utm_medium' => '', 'utm_campaign' => '', 'utm_content' => ''],
            CampaignVisitCounter::NewTagLimit,
            CampaignVisitCounter::RowLimit,
        );

        (new CampaignVisitCounter($settings, $visits, $auth))->count(Request::create('/?utm_source=email', server: ['HTTP_USER_AGENT' => 'Mozilla/5.0']));
    }
}
