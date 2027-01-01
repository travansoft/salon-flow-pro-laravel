<?php

namespace Tests\Unit\Marketing;

use App\Services\Marketing\MarketingSettings;
use App\Services\Marketing\PublicSite;
use Mockery;
use Tests\TestCase;

class PublicSiteContactTest extends TestCase
{
    private function siteWith(?string $phone, ?string $email): PublicSite
    {
        $settings = Mockery::mock(MarketingSettings::class);
        $settings->shouldReceive('value')->with('website', 'support_phone')->andReturn($phone);
        $settings->shouldReceive('value')->with('website', 'support_email')->andReturn($email);

        return new PublicSite($settings);
    }

    public function test_standard_contacts_are_used_when_nothing_is_saved(): void
    {
        $site = $this->siteWith(null, null);

        $this->assertSame('+91 96561 96174', $site->supportPhone());
        $this->assertSame('tel:+919656196174', $site->supportPhoneLink());
        $this->assertSame('salon@trava.co.in', $site->supportEmail());
    }

    public function test_saved_contacts_replace_the_standard_ones(): void
    {
        $site = $this->siteWith('+91 98765 43210', 'help@example.com');

        $this->assertSame('+91 98765 43210', $site->supportPhone());
        $this->assertSame('tel:+919876543210', $site->supportPhoneLink());
        $this->assertSame('help@example.com', $site->supportEmail());
    }
}
