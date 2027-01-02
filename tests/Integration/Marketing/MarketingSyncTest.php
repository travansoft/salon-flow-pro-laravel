<?php

namespace Tests\Integration\Marketing;

use App\Enums\SubscriptionStatus;
use App\Jobs\RunMarketingSync;
use App\Models\Bill;
use App\Models\PlatformAdmin;
use App\Models\Tenant;
use App\Services\Marketing\MarketingSettings;
use App\Services\Marketing\MarketingSyncService;
use App\Services\PlatformSettingsService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class MarketingSyncTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    /** @var array<string, array<int, array<int, mixed>>> */
    private array $sheet = [];

    private int $clarityStatus = 200;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now('Asia/Kolkata')->setDate(2027, 1, 10)->setTime(6, 0));
        Http::preventStrayRequests();
    }

    private function configure(): void
    {
        openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA, ...$this->openSslConfig()]), $privateKey, null, $this->openSslConfig());

        $values = [
            'ga4.enabled' => '1', 'ga4.property_id' => '123456789',
            'search_console.enabled' => '1', 'search_console.property' => 'https://salon.trava.co.in/',
            'clarity.enabled' => '1', 'clarity.token' => Crypt::encryptString('clarity-token'),
            'sheet.enabled' => '1', 'sheet.sheet_id' => 'sheet-id-abcdefghijklmnop',
            'sheet.service_account' => Crypt::encryptString(json_encode(['client_email' => 'sync@x.iam.gserviceaccount.com', 'private_key' => $privateKey])),
        ];

        app(PlatformSettingsService::class)->setMany(array_combine(
            array_map(fn (string $key): string => MarketingSettings::Prefix.$key, array_keys($values)),
            array_values($values),
        ));
        app(MarketingSettings::class)->forget();
    }

    /** @return array<string, string> */
    private function openSslConfig(): array
    {
        $bundled = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';

        return is_file($bundled) ? ['config' => $bundled] : [];
    }

    private function fakeApis(): void
    {
        Http::fake(function (Request $request) {
            $url = urldecode($request->url());

            if (str_contains($url, 'oauth2.googleapis.com')) {
                return Http::response(['access_token' => 'token']);
            }

            if (str_contains($url, 'runReport')) {
                $events = in_array(['name' => 'eventName'], $request['dimensions'], true);
                $values = $events ? ['20270109', 'google', 'launch', 'sign_up', 'ad1', '4'] : ['20270109', 'google', 'cpc', 'launch', 'ad1', '2', '3', '1', '90'];
                $split = count($request['dimensions']);

                return Http::response(['rowCount' => 1, 'rows' => [[
                    'dimensionValues' => array_map(fn (string $value): array => ['value' => $value], array_slice($values, 0, $split)),
                    'metricValues' => array_map(fn (string $value): array => ['value' => $value], array_slice($values, $split)),
                ]]]);
            }

            if (str_contains($url, 'searchAnalytics')) {
                return Http::response(['rows' => [['keys' => ['2027-01-09', '=salon software', 'https://salon.trava.co.in/'], 'clicks' => 5, 'impressions' => 50, 'position' => 3.25]]]);
            }

            if (str_contains($url, 'clarity.ms')) {
                return Http::response([
                    ['metricName' => 'Traffic', 'information' => [['totalSessionCount' => '12']]],
                    ['metricName' => 'Scroll Depth', 'information' => [['averageScrollDepth' => 61.5]]],
                ], $this->clarityStatus);
            }

            if (str_contains($url, '?fields=sheets.properties.title')) {
                return Http::response(['sheets' => []]);
            }

            if (str_contains($url, ':batchUpdate')) {
                return Http::response([]);
            }

            preg_match('#/values/([A-Za-z]+)#', $url, $match);
            $tab = $match[1];

            if ($request->method() === 'PUT') {
                $this->sheet[$tab] = $request['values'];

                return Http::response([]);
            }

            return Http::response(['values' => $this->sheet[$tab] ?? []]);
        });
    }

    /** @return array<int, array<int, mixed>> rows below the header that hold data */
    private function rows(string $tab): array
    {
        return array_values(array_filter(array_slice($this->sheet[$tab], 1), fn (array $row): bool => $row[0] !== ''));
    }

    public function test_it_writes_totals_to_each_tab_and_leaves_out_test_salons(): void
    {
        $this->configure();
        $this->fakeApis();
        $counted = Tenant::factory()->create(['signup_mode' => 'trial', 'utm_source' => 'google', 'utm_campaign' => 'launch', 'subscription_status' => SubscriptionStatus::Active, 'created_at' => now()->subDay()]);
        $testSalon = Tenant::factory()->create(['signup_mode' => 'trial', 'created_at' => now()->subDay()]);
        app(TenantContext::class)->set($counted);
        Bill::factory()->create(['tenant_id' => $counted->id]);
        app(PlatformSettingsService::class)->setMany(['mkt.test_salons.enabled' => '1', 'mkt.test_salons.salon_ids' => json_encode([$testSalon->id])]);
        app(MarketingSettings::class)->forget();

        $this->artisan('marketing:sync')->assertSuccessful();

        $this->assertSame([['2027-01-09', 'google', 'cpc', 'launch', 'ad1', 2, 3, 1, 45.0]], $this->rows('Traffic'));
        $this->assertSame([['2027-01-09', 'google', 'launch', 'sign_up', 4, 'ad1']], $this->rows('Events'));
        $this->assertSame([['2027-01-09', '=salon software', 'https://salon.trava.co.in/', 5, 50, 3.3]], $this->rows('Search'));
        $this->assertSame([['2027-01-09', 12, 61.5, '', '']], $this->rows('Clarity'));
        $this->assertSame([['2027-01-09', 'google', 'launch', 1, 1, 1, 0, '']], $this->rows('Signups'));
        $this->assertStringNotContainsString($counted->name, json_encode($this->sheet));
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'valueInputOption=RAW'));
    }

    public function test_running_again_updates_rows_and_keeps_older_days(): void
    {
        $this->configure();
        $this->fakeApis();
        $this->sheet['Traffic'] = [['date'], ['2026-12-01', 'old'], ['2027-01-09', 'stale']];

        $this->artisan('marketing:sync')->assertSuccessful();
        $this->artisan('marketing:sync')->assertSuccessful();

        $this->assertSame(['2026-12-01', '2027-01-09'], array_column($this->rows('Traffic'), 0));
        $this->assertSame('google', $this->rows('Traffic')[1][1]);
        $this->assertCount(1, $this->rows('Search'));
    }

    public function test_one_failing_source_is_recorded_and_the_rest_continue(): void
    {
        $this->configure();
        $this->clarityStatus = 429;
        $this->fakeApis();

        $this->artisan('marketing:sync')->assertFailed();

        $this->assertNotEmpty($this->rows('Signups') + $this->rows('Search'));
        $status = collect($this->sheet['Status'])->keyBy(0);
        $this->assertStringStartsWith('Error: Clarity allows 10', $status['Clarity'][2]);
        $this->assertSame('Updated', $status['Search'][2]);
        $this->assertFalse(app(MarketingSyncService::class)->lastRun()['results']['Clarity']['ok']);
    }

    public function test_switched_off_sheet_makes_no_calls(): void
    {
        $this->artisan('marketing:sync')->assertFailed();

        Http::assertNothingSent();
    }

    public function test_google_access_is_read_only_for_analytics_and_search(): void
    {
        $this->configure();
        $this->fakeApis();

        app(MarketingSyncService::class)->run();

        $scopes = Http::recorded(fn (Request $request): bool => str_contains($request->url(), 'oauth2'))
            ->map(fn (array $pair): string => json_decode(base64_decode(strtr(explode('.', $pair[0]['assertion'])[1], '-_', '+/')), true)['scope'])
            ->unique()->values()->all();

        $this->assertEqualsCanonicalizing([
            'https://www.googleapis.com/auth/spreadsheets',
            'https://www.googleapis.com/auth/analytics.readonly',
            'https://www.googleapis.com/auth/webmasters.readonly',
        ], $scopes);
    }

    public function test_sync_now_queues_the_job_and_connection_test_reports_failures(): void
    {
        Queue::fake();
        $this->setUpMainDomain();
        $this->actingAs(PlatformAdmin::factory()->create(['role' => PlatformAdmin::RoleOperations]), 'super_admin');

        $this->postToSuperAdmin('/marketing/sync')->assertRedirect();
        $this->postToSuperAdmin('/marketing/test/ga4')->assertSessionHas('status', 'Connection test failed. Save the Property ID first.');

        Queue::assertPushed(RunMarketingSync::class);
        $this->getFromSuperAdmin('/marketing')->assertOk()->assertSee('Sync now');
    }
}
