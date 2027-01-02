<?php

namespace Tests\Integration\Marketing;

use App\Models\Plan;
use App\Models\Tenant;
use App\Repositories\Contracts\CampaignVisitRepositoryInterface;
use App\Services\Marketing\MarketingSettings;
use App\Services\Marketing\MarketingSyncService;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\Concerns\OpensCampaignLinks;
use Tests\TestCase;

class PostReportSyncTest extends TestCase
{
    use ActsAsSuperAdmin, OpensCampaignLinks, RefreshDatabase;

    /** @var array<string, array<int, array<int, mixed>>> */
    private array $sheet = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now('Asia/Kolkata')->setDate(2027, 1, 10)->setTime(12, 0));
        $this->setUpMainDomain();
        Plan::factory()->create(['slug' => 'growth']);
        Mail::fake();
        Http::preventStrayRequests();
    }

    private function configureSheet(): void
    {
        $bundled = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
        $config = ['private_key_bits' => 2048, ...(is_file($bundled) ? ['config' => $bundled] : [])];
        openssl_pkey_export(openssl_pkey_new($config), $privateKey, null, $config);

        app(PlatformSettingsService::class)->setMany([
            'mkt.sheet.enabled' => '1',
            'mkt.sheet.sheet_id' => 'sheet-id-abcdefghijklmnop',
            'mkt.sheet.service_account' => Crypt::encryptString(json_encode(['client_email' => 'sync@x.iam.gserviceaccount.com', 'private_key' => $privateKey])),
        ]);
        app(MarketingSettings::class)->forget();

        Http::fake(function (Request $request) {
            $url = urldecode($request->url());

            if (str_contains($url, 'oauth2.googleapis.com')) {
                return Http::response(['access_token' => 'token']);
            }

            if (str_contains($url, '?fields=sheets.properties.title') || str_contains($url, ':batchUpdate')) {
                return Http::response([]);
            }

            preg_match('#/values/([A-Za-z]+)#', $url, $match);

            if ($request->method() === 'PUT') {
                $this->sheet[$match[1]] = $request['values'];

                return Http::response([]);
            }

            return Http::response(['values' => $this->sheet[$match[1]] ?? []]);
        });
    }

    /** @return array<int, array<int, mixed>> */
    private function rows(string $tab): array
    {
        return array_values(array_filter(array_slice($this->sheet[$tab], 1), fn (array $row): bool => $row[0] !== ''));
    }

    public function test_a_post_is_followed_from_the_link_to_the_sheet_until_the_salon_is_excluded(): void
    {
        $this->switchVisitCount(true);
        $this->configureSheet();

        $this->openLink($this->post)->assertOk();
        $this->openLink($this->post, ['Referer' => route('landing')], 'pricing')->assertOk();
        $this->openLink(['plan' => 'growth', ...$this->post], ['Referer' => route('pricing')], 'registration.create')->assertOk();
        $this->post(route('registration.store'), [
            'salon_name' => 'Test Studio', 'owner_name' => 'Test', 'email' => 'test@example.com', 'phone' => '9876543210',
            'username' => 'tester', 'password' => 'password123', 'password_confirmation' => 'password123', 'salon_id' => 'teststudio',
        ])->assertRedirect(route('registration.sent'));

        $tenant = Tenant::query()->where('slug', 'teststudio')->firstOrFail();
        $this->assertSame($this->post, $tenant->only(array_keys($this->post)));

        app(MarketingSyncService::class)->run();

        $content = $this->post['utm_content'];
        $this->assertSame([['2027-01-10', 'facebook-group', 'launch-jan-2027', 1, 0, 0, 0, $content]], $this->rows('Signups'));
        $this->assertSame([['2027-01-10', 'facebook-group', 'launch-jan-2027', $content, 1, 1, 0, 0, 0]], $this->rows('Posts'));

        app(PlatformSettingsService::class)->setMany(['mkt.test_salons.enabled' => '1', 'mkt.test_salons.salon_ids' => json_encode([$tenant->id])]);
        app(MarketingSettings::class)->forget();
        app(MarketingSyncService::class)->run();

        $this->assertSame([], $this->rows('Signups'));
        $this->assertSame([['2027-01-10', 'facebook-group', 'launch-jan-2027', $content, 1, 0, 0, 0, 0]], $this->rows('Posts'));
    }

    public function test_the_repository_limits_new_tags_and_rows_but_keeps_counting_known_posts(): void
    {
        $visits = app(CampaignVisitRepositoryInterface::class);
        $tags = fn (string $content): array => [...$this->post, 'utm_content' => $content];

        $visits->record('2027-01-09', $tags('known'), 2, 10);
        $visits->record('2027-01-10', $tags('new-one'), 2, 10);
        $visits->record('2027-01-10', $tags('new-two'), 2, 10);
        $visits->record('2027-01-10', $tags('new-three'), 2, 10);
        $visits->record('2027-01-10', $tags('known'), 2, 10);
        $visits->record('2027-01-10', $tags('known'), 2, 10);

        $this->assertDatabaseMissing('campaign_visits', ['utm_content' => 'new-three']);
        $this->assertDatabaseHas('campaign_visits', ['visit_date' => '2027-01-10', 'utm_content' => 'known', 'visits' => 2, 'is_new' => false]);

        $visits->record('2027-01-10', $tags('over-the-row-limit'), 100, 3);

        $this->assertDatabaseMissing('campaign_visits', ['utm_content' => 'over-the-row-limit']);
    }
}
