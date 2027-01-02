<?php

namespace Tests\Integration\Public;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class AppPrivacyPolicyContentTest extends TestCase
{
    use ActsAsTenant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpTenant();
    }

    public function test_app_and_website_privacy_policies_share_the_same_sections(): void
    {
        $app = $this->get('http://salonflow.test/app-privacy-policy')->assertOk()->getContent();
        $website = $this->get('http://salonflow.test/privacy-policy')->assertOk()->getContent();

        preg_match_all('/<h2>.*?<\/h2>/', $app, $appSections);
        preg_match_all('/<h2>.*?<\/h2>/', $website, $websiteSections);

        $this->assertCount(11, $appSections[0]);
        $this->assertSame($appSections[0], $websiteSections[0]);
    }

    public function test_website_privacy_policy_still_links_to_the_terms(): void
    {
        $this->get('http://salonflow.test/privacy-policy')
            ->assertOk()
            ->assertSee('See also our <a href="'.route('terms').'">', false);
    }
}
