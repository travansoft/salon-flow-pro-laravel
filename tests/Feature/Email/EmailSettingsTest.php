<?php

namespace Tests\Feature\Email;

use App\Models\PlatformAdmin;
use App\Models\SuperAdminActivityLog;
use App\Services\MailSettingsService;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class EmailSettingsTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    private PlatformAdmin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
        $this->admin = PlatformAdmin::factory()->create();
    }

    /** @return array<string, mixed> */
    private function validSettings(array $overrides = []): array
    {
        return array_merge([
            'mailer' => 'smtp',
            'host' => 'smtp.example.com',
            'port' => 587,
            'encryption' => 'tls',
            'username' => 'mailer',
            'password' => 'top-secret-pass',
            'from_address' => 'hello@example.com',
            'from_name' => 'Trava Salon',
        ], $overrides);
    }

    private function save(array $overrides = []): void
    {
        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings', $this->validSettings($overrides));
    }

    public function test_super_admin_can_view_email_settings(): void
    {
        $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/email-settings')->assertOk()->assertSee('Send test email');
    }

    public function test_guest_is_redirected_from_email_settings(): void
    {
        $this->getFromSuperAdmin('/email-settings')->assertRedirect();
    }

    public function test_super_admin_can_save_smtp_settings(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings', $this->validSettings());

        $response->assertRedirect();
        $this->assertDatabaseHas('platform_settings', ['key' => PlatformSettingsService::MailHost, 'value' => 'smtp.example.com']);
        $this->assertDatabaseHas('super_admin_activity_logs', ['action' => 'email_settings.updated']);
    }

    public function test_activity_log_never_contains_the_password(): void
    {
        $this->save();

        $this->assertSame(1, SuperAdminActivityLog::query()->where('action', 'email_settings.updated')->count());
        $this->assertSame(0, SuperAdminActivityLog::query()->where('description', 'like', '%top-secret-pass%')->count());
    }

    public function test_password_is_never_rendered_back(): void
    {
        $this->save();

        $response = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/email-settings');

        $response->assertOk()->assertDontSee('top-secret-pass')->assertSee('Password saved');
    }

    public function test_blank_password_keeps_the_existing_one(): void
    {
        $this->save();

        $this->save(['password' => '', 'host' => 'smtp2.example.com']);

        $stored = app(PlatformSettingsService::class)->get(PlatformSettingsService::MailPassword);
        $this->assertSame('top-secret-pass', Crypt::decryptString($stored));
        $this->assertSame('smtp2.example.com', app(PlatformSettingsService::class)->get(PlatformSettingsService::MailHost));
    }

    public function test_validation_rejects_bad_port_and_from_address(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings', $this->validSettings(['port' => 70000, 'from_address' => 'nope']));

        $response->assertSessionHasErrors(['port', 'from_address']);
    }

    public function test_host_is_required_for_smtp_but_not_for_log_only(): void
    {
        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings', $this->validSettings(['host' => '']))->assertSessionHasErrors('host');

        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings', $this->validSettings(['mailer' => 'log', 'host' => '', 'port' => '']))->assertSessionHasNoErrors();
    }

    /** @return array<string, mixed> */
    private function graphSettings(array $overrides = []): array
    {
        return $this->validSettings(array_merge([
            'mailer' => 'graph',
            'host' => '',
            'port' => '',
            'graph_tenant_id' => 'contoso.onmicrosoft.com',
            'graph_client_id' => '22222222-2222-2222-2222-222222222222',
            'graph_client_secret' => 'graph-top-secret',
        ], $overrides));
    }

    public function test_super_admin_can_save_graph_settings(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings', $this->graphSettings());

        $response->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('platform_settings', ['key' => PlatformSettingsService::MailMailer, 'value' => 'graph']);
        $this->assertDatabaseHas('platform_settings', ['key' => PlatformSettingsService::MailGraphTenantId, 'value' => 'contoso.onmicrosoft.com']);
    }

    public function test_graph_secret_is_encrypted_never_rendered_and_never_logged(): void
    {
        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings', $this->graphSettings());

        $stored = app(PlatformSettingsService::class)->get(PlatformSettingsService::MailGraphClientSecret);
        $this->assertSame('graph-top-secret', Crypt::decryptString($stored));

        $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/email-settings')
            ->assertOk()
            ->assertDontSee('graph-top-secret')
            ->assertSee('Secret saved');

        $this->assertSame(0, SuperAdminActivityLog::query()->where('description', 'like', '%graph-top-secret%')->count());
    }

    public function test_blank_graph_secret_keeps_the_saved_one(): void
    {
        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings', $this->graphSettings());

        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings', $this->graphSettings(['graph_client_secret' => '']))->assertSessionHasNoErrors();

        $stored = app(PlatformSettingsService::class)->get(PlatformSettingsService::MailGraphClientSecret);
        $this->assertSame('graph-top-secret', Crypt::decryptString($stored));
    }

    public function test_graph_requires_tenant_client_and_first_time_secret(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings', $this->graphSettings([
            'graph_tenant_id' => '',
            'graph_client_id' => '',
            'graph_client_secret' => '',
        ]));

        $response->assertSessionHasErrors(['graph_tenant_id', 'graph_client_id', 'graph_client_secret']);
    }

    public function test_graph_rejects_malformed_tenant_and_client_ids(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings', $this->graphSettings([
            'graph_tenant_id' => 'evil.com/../x?y',
            'graph_client_id' => 'not-a-guid',
        ]));

        $response->assertSessionHasErrors(['graph_tenant_id', 'graph_client_id']);
    }

    public function test_graph_fields_are_not_required_for_smtp(): void
    {
        $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings', $this->validSettings())->assertSessionHasNoErrors();
    }

    public function test_guest_cannot_update_graph_settings(): void
    {
        $this->putToSuperAdmin('/email-settings', $this->graphSettings())->assertRedirect();

        $this->assertDatabaseMissing('platform_settings', ['key' => PlatformSettingsService::MailGraphClientId]);
    }

    public function test_test_email_success_shows_confirmation(): void
    {
        $this->save(['mailer' => 'log']);

        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin('/email-settings/test', ['test_recipient' => 'owner@example.com']);

        $response->assertRedirect()->assertSessionHas('status', 'Test email sent to owner@example.com.');
    }

    public function test_test_email_failure_shows_the_smtp_error(): void
    {
        $this->save(['host' => '127.0.0.1', 'port' => 1, 'encryption' => 'none']);

        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin('/email-settings/test', ['test_recipient' => 'owner@example.com']);

        $response->assertRedirect()->assertSessionHas('email_test_error');
        $this->assertNotEmpty(session('email_test_error'));
    }

    public function test_test_email_requires_a_valid_recipient(): void
    {
        $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin('/email-settings/test', ['test_recipient' => 'bad'])->assertSessionHasErrors('test_recipient');
    }

    public function test_saving_invalidates_the_cached_settings(): void
    {
        $service = app(MailSettingsService::class);
        $service->stored();

        $this->save(['mailer' => 'log']);

        $this->assertSame('log', $service->stored()[PlatformSettingsService::MailMailer]);
    }
}
