<?php

namespace Tests\Feature\Marketing;

use App\Models\PlatformAdmin;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Marketing\MarketingSettings;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\Concerns\ActsAsTenant;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use ActsAsSuperAdmin, ActsAsTenant, RefreshDatabase;

    private const Pages = ['landing', 'pricing', 'about', 'registration.create', 'terms', 'privacy', 'refundPolicy', 'disclaimer'];

    /** @param array<string, string> $values keyed "group.field" */
    private function settings(array $values): void
    {
        $prefixed = [];

        foreach ($values as $key => $value) {
            $prefixed[MarketingSettings::Prefix.$key] = $value;
        }

        app(PlatformSettingsService::class)->setMany($prefixed);
        app(MarketingSettings::class)->forget();
    }

    private function mainUrl(string $path): string
    {
        return 'http://'.config('tenancy.main_domain').$path;
    }

    private function everythingOn(): void
    {
        $this->settings([
            'ga4.enabled' => '1', 'ga4.measurement_id' => 'G-TEST1234',
            'clarity.enabled' => '1', 'clarity.project_id' => 'abcdef1234',
            'consent.enabled' => '1',
            'website.enabled' => '1', 'website.public_url' => 'https://salon.trava.co.in',
            'website.whatsapp_number' => '919876543210', 'website.whatsapp_message' => 'Hi there',
            'website.play_store_url' => 'https://play.google.com/store/apps/details?id=in.trava.salon',
            'search_console.enabled' => '1', 'search_console.verification_code' => 'verification-code-1234567890',
        ]);
    }

    public function test_public_pages_work_with_no_settings_and_load_nothing(): void
    {
        foreach (self::Pages as $page) {
            $this->get(route($page))->assertOk()
                ->assertDontSee('googletagmanager.com', false)
                ->assertDontSee('clarity.ms', false)
                ->assertDontSee('wa.me/', false)
                ->assertDontSee('google-site-verification', false);
        }
    }

    public function test_public_pages_offer_consent_before_analytics_and_show_links(): void
    {
        $this->everythingOn();

        $this->get(route('landing'))->assertOk()
            ->assertSee('id="consent-banner"', false)
            ->assertSee('G-TEST1234')
            ->assertDontSee('<script async src="https://www.googletagmanager.com', false)
            ->assertSee('https://wa.me/919876543210?text=Hi%20there', false)
            ->assertSee('Get the Android app')
            ->assertSee('<meta name="google-site-verification" content="verification-code-1234567890">', false);
    }

    public function test_footer_shows_the_saved_support_contacts(): void
    {
        $this->settings(['website.enabled' => '1', 'website.support_phone' => '+91 98765 43210', 'website.support_email' => 'help@example.com']);

        $this->get(route('landing'))->assertOk()
            ->assertSee('+91 98765 43210')
            ->assertSee('mailto:help@example.com', false);
    }

    public function test_nothing_loads_while_the_consent_banner_is_off(): void
    {
        $this->everythingOn();
        $this->settings(['consent.enabled' => '0']);

        $this->get(route('landing'))->assertDontSee('G-TEST1234');
    }

    public function test_salon_panel_never_loads_analytics(): void
    {
        $this->everythingOn();
        $this->setUpTenant();
        $user = User::factory()->for($this->tenant)->create();

        foreach ([$this->getFromTenant('/login'), $this->actingAs($user)->getFromTenant('/profile')] as $response) {
            $response->assertOk()->assertDontSee('G-TEST1234')->assertDontSee('abcdef1234')->assertDontSee('consent-banner');
        }
    }

    public function test_platform_panel_never_loads_analytics(): void
    {
        $this->everythingOn();
        $this->setUpMainDomain();
        $this->actingAs(PlatformAdmin::factory()->create(), 'super_admin');

        foreach (['/tenants', '/marketing'] as $uri) {
            $this->getFromSuperAdmin($uri)->assertOk()->assertDontSee('consent-banner')->assertDontSee('googletagmanager.com', false);
        }
    }

    public function test_invalid_verification_link_page_loads_no_analytics(): void
    {
        $this->everythingOn();
        $tenant = Tenant::factory()->create();

        $this->get(route('registration.verify', ['tenantId' => $tenant->id]))->assertOk()->assertDontSee('G-TEST1234');
    }

    public function test_canonical_points_to_the_public_site_url_and_titles_are_unique(): void
    {
        $this->everythingOn();
        $titles = [];

        foreach (self::Pages as $page) {
            $html = $this->get(route($page, ['utm_source' => 'x']))->getContent();
            $path = rtrim((string) parse_url(route($page), PHP_URL_PATH), '/');

            $this->assertStringContainsString('<link rel="canonical" href="https://salon.trava.co.in'.$path.'">', $html);
            $this->assertStringContainsString('property="og:title"', $html);
            preg_match('/<title>(.*?)<\/title>/', $html, $match);
            preg_match('/name="description" content="(.*?)"/', $html, $description);
            $titles[] = $match[1];
            $this->assertNotEmpty($description[1]);
        }

        $this->assertSame($titles, array_unique($titles));
    }

    public function test_sitemap_lists_public_pages_and_robots_references_it(): void
    {
        $this->everythingOn();

        $this->get($this->mainUrl('/sitemap.xml'))->assertOk()
            ->assertSee('<loc>https://salon.trava.co.in/pricing</loc>', false)
            ->assertDontSee('login')
            ->assertDontSee('verify');
        $this->get($this->mainUrl('/robots.txt'))->assertOk()->assertSee('Sitemap: https://salon.trava.co.in/sitemap.xml');
    }

    public function test_sandbox_hosts_are_kept_out_of_search(): void
    {
        $this->get('http://salon.sandbox.test/up')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get(route('landing'))->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_pricing_questions_describe_online_payment_and_both_periods(): void
    {
        $this->get(route('pricing'))->assertSee('prepaid, monthly or yearly')->assertDontSee('UPI or bank transfer');
    }
}
