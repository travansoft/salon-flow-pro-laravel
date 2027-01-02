<?php

namespace Tests\Feature\Public;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class AppPrivacyPolicyTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
    }

    public function test_app_privacy_policy_is_public(): void
    {
        $this->get('http://salonflow.test/app-privacy-policy')
            ->assertOk()
            ->assertSee('Privacy Policy')
            ->assertSee('Digital Personal Data Protection Act')
            ->assertSee('salon@trava.co.in');
    }

    public function test_app_privacy_policy_offers_no_way_to_pricing_or_payment(): void
    {
        $html = $this->get('http://salonflow.test/app-privacy-policy')->assertOk()->getContent();

        preg_match_all('/<a\s[^>]*href="([^"]*)"/', $html, $matches);

        $this->assertNotEmpty($matches[1]);

        foreach ($matches[1] as $href) {
            $this->assertStringStartsWith('mailto:', $href);
        }

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<form', $html);
    }
}
