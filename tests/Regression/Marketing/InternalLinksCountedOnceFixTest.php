<?php

namespace Tests\Regression\Marketing;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\Concerns\OpensCampaignLinks;
use Tests\TestCase;

class InternalLinksCountedOnceFixTest extends TestCase
{
    use ActsAsSuperAdmin, OpensCampaignLinks, RefreshDatabase;

    public function test_clicking_through_to_pricing_does_not_count_the_post_again(): void
    {
        $this->setUpMainDomain();
        $this->switchVisitCount(true);

        $this->openLink($this->post, ['Referer' => 'https://l.facebook.com/']);
        $this->openLink($this->post, ['Referer' => route('landing', $this->post)], 'pricing');
        $this->openLink($this->post, ['Sec-Fetch-Site' => 'same-origin'], 'pricing');

        $this->assertDatabaseHas('campaign_visits', ['visits' => 1]);
    }
}
