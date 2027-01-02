<?php

namespace Tests\Feature\Marketing;

use App\Models\CampaignVisit;
use App\Models\PlatformAdmin;
use App\Models\User;
use App\Repositories\Contracts\CampaignVisitRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\Concerns\OpensCampaignLinks;
use Tests\TestCase;

class CampaignVisitCountTest extends TestCase
{
    use ActsAsSuperAdmin, OpensCampaignLinks, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
        $this->switchVisitCount(true);
    }

    public function test_a_tagged_visit_adds_one_to_the_day_total(): void
    {
        $this->openLink($this->post)->assertOk();
        $this->openLink($this->post)->assertOk();

        $this->assertDatabaseCount('campaign_visits', 1);
        $this->assertDatabaseHas('campaign_visits', [...$this->post, 'visits' => 2]);
    }

    public function test_counting_adds_no_cookie(): void
    {
        $tagged = $this->openLink($this->post)->headers->getCookies();
        $plain = $this->openLink([])->headers->getCookies();

        $this->assertSame(
            array_map(fn ($cookie): string => $cookie->getName(), $plain),
            array_map(fn ($cookie): string => $cookie->getName(), $tagged),
        );
    }

    /** @return array<string, array{string}> */
    public static function robots(): array
    {
        return [
            'facebook preview' => ['facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)'],
            'whatsapp preview' => ['WhatsApp/2.23.20.0 A'],
            'google' => ['Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'],
            'linkedin' => ['LinkedInBot/1.0'],
            'telegram' => ['TelegramBot (like TwitterBot)'],
            'curl' => ['curl/8.4.0'],
            'no user agent' => [''],
        ];
    }

    #[DataProvider('robots')]
    public function test_a_robot_adds_nothing(string $agent): void
    {
        $this->openLink($this->post, ['User-Agent' => $agent])->assertOk();

        $this->assertDatabaseCount('campaign_visits', 0);
    }

    public function test_a_phone_whose_name_contains_bot_is_counted(): void
    {
        $this->openLink($this->post, ['User-Agent' => 'Mozilla/5.0 (Linux; Android 12; CUBOT NOTE 20) Chrome/126.0 Mobile Safari/537.36']);

        $this->assertDatabaseCount('campaign_visits', 1);
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function ignoredTags(): array
    {
        return [
            'no tags' => [[]],
            'no source' => [['utm_content' => 'post-1']],
            'capitals' => [['utm_source' => 'Facebook']],
            'underscore' => [['utm_source' => 'facebook', 'utm_content' => 'post_1']],
            'space' => [['utm_source' => 'face book']],
            'markup' => [['utm_source' => '<script>']],
            'too long' => [['utm_source' => str_repeat('a', 81)]],
            'array' => [['utm_source' => ['a']]],
        ];
    }

    /** @param array<string, mixed> $tags */
    #[DataProvider('ignoredTags')]
    public function test_missing_or_badly_formed_tags_add_nothing(array $tags): void
    {
        $this->openLink($tags)->assertOk();

        $this->assertDatabaseCount('campaign_visits', 0);
    }

    public function test_head_prefetch_and_switched_off_add_nothing(): void
    {
        $this->call('HEAD', route('landing', $this->post), server: ['HTTP_USER_AGENT' => self::Browser])->assertOk();
        $this->openLink($this->post, ['Sec-Purpose' => 'prefetch']);
        $this->switchVisitCount(false);
        $this->openLink($this->post);

        $this->assertDatabaseCount('campaign_visits', 0);
    }

    public function test_logged_in_salon_users_and_admins_are_not_counted(): void
    {
        $this->actingAs(User::factory()->create());
        $this->openLink($this->post);
        auth()->guard('web')->logout();

        $this->actingAs(PlatformAdmin::factory()->create(), 'super_admin');
        $this->openLink($this->post);

        $this->assertDatabaseCount('campaign_visits', 0);
    }

    public function test_the_page_still_loads_when_counting_fails(): void
    {
        $this->mock(CampaignVisitRepositoryInterface::class)->shouldReceive('record')->once()->andThrow(new RuntimeException('down'));

        $this->openLink($this->post)->assertOk();
    }

    public function test_the_switch_is_saved_from_the_marketing_settings(): void
    {
        $this->switchVisitCount(false);
        $this->actingAs(PlatformAdmin::factory()->create(['role' => PlatformAdmin::RoleOperations]), 'super_admin');

        $this->getFromSuperAdmin('/marketing/visit_count/edit')->assertOk()->assertSee('Switched on');
        $this->putToSuperAdmin('/marketing/visit_count', ['enabled' => '1'])->assertRedirect();

        $this->assertDatabaseHas('platform_settings', ['key' => 'mkt.visit_count.enabled', 'value' => '1']);
    }

    public function test_the_posts_page_shows_totals_for_the_chosen_dates(): void
    {
        $this->travelTo(now('Asia/Kolkata')->setDate(2027, 1, 10));
        CampaignVisit::factory()->create(['visit_date' => '2027-01-05', 'utm_content' => 'post-one', 'visits' => 7]);
        CampaignVisit::factory()->create(['visit_date' => '2027-01-06', 'utm_content' => 'post-one', 'visits' => 5]);
        CampaignVisit::factory()->create(['visit_date' => '2026-11-01', 'utm_content' => 'old-post']);
        $this->actingAs(PlatformAdmin::factory()->create(['role' => PlatformAdmin::RoleOperations]), 'super_admin');

        $this->getFromSuperAdmin('/marketing/posts')->assertOk()
            ->assertSee('post-one')
            ->assertDontSee('old-post')
            ->assertViewHas('totals', fn (array $totals): bool => $totals[0]['visits'] === 12);
        $this->getFromSuperAdmin('/marketing/posts?from=2026-11-01&to=2026-11-01')->assertSee('old-post')->assertDontSee('post-one');
        $this->getFromSuperAdmin('/marketing/posts?from=2027-01-09&to=2027-01-01')->assertSessionHasErrors('to');
    }

    public function test_guests_cannot_open_the_posts_page(): void
    {
        $this->getFromSuperAdmin('/marketing/posts')->assertRedirect();
    }
}
