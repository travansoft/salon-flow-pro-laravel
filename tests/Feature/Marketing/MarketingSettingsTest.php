<?php

namespace Tests\Feature\Marketing;

use App\Models\PlatformAdmin;
use App\Models\PlatformSetting;
use App\Models\SuperAdminActivityLog;
use App\Services\Marketing\MarketingSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class MarketingSettingsTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    private PlatformAdmin $operations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
        $this->operations = PlatformAdmin::factory()->create(['role' => PlatformAdmin::RoleOperations]);
        $this->actingAs($this->operations, 'super_admin');
    }

    private function keyFile(array $overrides = []): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('key.json', json_encode(array_merge([
            'type' => 'service_account',
            'client_email' => 'sync@trava.iam.gserviceaccount.com',
            'private_key' => "-----BEGIN PRIVATE KEY-----\nsecret-key-body\n-----END PRIVATE KEY-----\n",
            'token_uri' => 'https://oauth2.googleapis.com/token',
        ], $overrides)));
    }

    public function test_operations_admin_can_view_and_edit_marketing_settings(): void
    {
        $this->getFromSuperAdmin('/marketing')->assertOk()->assertDontSee('<input type="text"', false);
        $this->getFromSuperAdmin('/marketing/website/edit')->assertOk()->assertSee('name="public_url"', false);
    }

    public function test_full_admin_can_manage_marketing_settings(): void
    {
        $this->actingAs(PlatformAdmin::factory()->create(), 'super_admin');

        $this->getFromSuperAdmin('/marketing')->assertOk();
    }

    public function test_operations_admin_cannot_open_other_platform_pages(): void
    {
        foreach (['/tenants', '/plans', '/admins', '/roles', '/revenue', '/payment-gateways', '/email-settings', '/activity'] as $uri) {
            $this->getFromSuperAdmin($uri)->assertForbidden();
        }
    }

    public function test_operations_admin_is_sent_from_the_dashboard_to_marketing(): void
    {
        $this->assertStringEndsWith('/marketing', $this->getFromSuperAdmin('/')->assertRedirect()->headers->get('Location'));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        auth('super_admin')->logout();

        $this->getFromSuperAdmin('/marketing')->assertRedirect($this->superAdminUrl('/login'));
    }

    public function test_saved_values_apply_at_once_and_are_logged_with_the_author(): void
    {
        $this->assertNull(app(MarketingSettings::class)->value('ga4', 'measurement_id'));

        $this->putToSuperAdmin('/marketing/ga4', ['enabled' => '1', 'measurement_id' => 'G-ABC12345', 'property_id' => '123456789'])->assertSessionHasNoErrors();

        $this->assertSame('G-ABC12345', app(MarketingSettings::class)->value('ga4', 'measurement_id'));
        $this->assertDatabaseHas('super_admin_activity_logs', [
            'platform_admin_id' => $this->operations->id,
            'description' => 'Google Analytics: Measurement ID: empty -> G-ABC12345',
        ]);
    }

    public function test_a_switched_off_group_gives_no_value(): void
    {
        $this->putToSuperAdmin('/marketing/ga4', ['enabled' => '0', 'measurement_id' => 'G-ABC12345']);

        $this->assertNull(app(MarketingSettings::class)->value('ga4', 'measurement_id'));
        $this->assertSame('G-ABC12345', app(MarketingSettings::class)->saved('ga4', 'measurement_id'));
    }

    public function test_badly_formatted_values_are_rejected(): void
    {
        $invalid = [
            'website' => ['public_url' => 'http://salon.trava.co.in', 'whatsapp_number' => '12ab', 'whatsapp_message' => '<script>', 'play_store_url' => 'https://example.com/app'],
            'ga4' => ['measurement_id' => 'UA-1', 'property_id' => 'abc'],
            'clarity' => ['project_id' => 'AB"<', 'token' => 'short'],
            'search_console' => ['verification_code' => '<meta>', 'property' => 'trava.co.in'],
            'consent' => ['text' => '<b>hi</b>', 'policy_url' => 'javascript:alert(1)'],
            'sheet' => ['sheet_id' => 'x', 'sync_time' => '25:00'],
            'test_salons' => ['salon_ids' => [999]],
        ];

        foreach ($invalid as $group => $input) {
            $fields = $group === 'test_salons' ? ['salon_ids.0'] : array_keys($input);

            $this->putToSuperAdmin("/marketing/{$group}", $input)->assertSessionHasErrors($fields);
        }

        $this->assertSame(0, PlatformSetting::query()->where('key', 'like', 'mkt.%')->count());
    }

    public function test_a_key_file_pointing_elsewhere_is_rejected(): void
    {
        $this->putToSuperAdmin('/marketing/sheet', ['service_account' => $this->keyFile(['token_uri' => 'https://attacker.test/token'])])
            ->assertSessionHasErrors('service_account');
    }

    public function test_secrets_are_encrypted_and_never_shown_or_logged(): void
    {
        $this->putToSuperAdmin('/marketing/clarity', ['enabled' => '1', 'token' => 'clarity-secret-token-1234567890']);
        $this->putToSuperAdmin('/marketing/sheet', ['enabled' => '1', 'service_account' => $this->keyFile()])->assertSessionHasNoErrors();

        $stored = PlatformSetting::query()->pluck('value')->implode(' ').SuperAdminActivityLog::query()->pluck('description')->implode(' ');
        $this->assertStringNotContainsString('clarity-secret-token', $stored);
        $this->assertStringNotContainsString('secret-key-body', $stored);
        $this->assertSame('clarity-secret-token-1234567890', app(MarketingSettings::class)->secret('clarity', 'token'));

        foreach (['/marketing', '/marketing/clarity/edit', '/marketing/sheet/edit'] as $uri) {
            $this->getFromSuperAdmin($uri)->assertDontSee('clarity-secret-token')->assertDontSee('secret-key-body');
        }

        $this->getFromSuperAdmin('/marketing')->assertSee('sync@trava.iam.gserviceaccount.com');
    }

    public function test_a_blank_secret_keeps_the_saved_one_and_remove_deletes_it(): void
    {
        $this->putToSuperAdmin('/marketing/clarity', ['token' => 'clarity-secret-token-1234567890']);
        $this->putToSuperAdmin('/marketing/clarity', ['token' => '', 'project_id' => 'abcdef1234']);

        $this->assertSame('clarity-secret-token-1234567890', app(MarketingSettings::class)->secret('clarity', 'token'));

        $this->deleteFromSuperAdmin('/marketing/clarity/token')->assertRedirect();

        $this->assertNull(app(MarketingSettings::class)->secret('clarity', 'token'));
        $this->assertDatabaseHas('super_admin_activity_logs', ['description' => 'Microsoft Clarity: Data Export API token removed']);
    }

    public function test_only_secret_fields_can_be_removed(): void
    {
        $this->deleteFromSuperAdmin('/marketing/clarity/project_id')->assertNotFound();
    }

    public function test_full_admin_can_give_another_admin_operations_access_but_not_change_their_own(): void
    {
        $admin = PlatformAdmin::factory()->create();
        $this->actingAs($admin, 'super_admin');
        $payload = ['name' => $admin->name, 'username' => $admin->username, 'role' => PlatformAdmin::RoleOperations];

        $this->putToSuperAdmin("/admins/{$admin->id}", $payload)->assertSessionHasErrors('role');

        $this->postToSuperAdmin('/admins', ['name' => 'Ops', 'username' => 'ops1', 'password' => 'password', 'role' => PlatformAdmin::RoleOperations]);
        $this->assertDatabaseHas('platform_admins', ['username' => 'ops1', 'role' => 'operations']);
    }
}
