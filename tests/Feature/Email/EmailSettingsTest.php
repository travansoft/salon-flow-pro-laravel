<?php

namespace Tests\Feature\Email;

use App\Models\PlatformAdmin;
use App\Models\SuperAdminActivityLog;
use App\Services\MailSettingsService;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Testing\TestResponse;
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

    /** @param array<string, mixed> $overrides */
    private function saveSmtp(array $overrides = []): TestResponse
    {
        return $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings/smtp', array_merge([
            'host' => 'smtp.example.com',
            'port' => 587,
            'encryption' => 'tls',
            'username' => 'mailer',
            'password' => 'top-secret-pass',
        ], $overrides));
    }

    /** @param array<string, mixed> $overrides */
    private function saveGraph(array $overrides = []): TestResponse
    {
        return $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings/graph', array_merge([
            'tenant_id' => 'contoso.onmicrosoft.com',
            'client_id' => '22222222-2222-2222-2222-222222222222',
            'client_secret' => 'graph-top-secret',
        ], $overrides));
    }

    /** @param array<string, mixed> $overrides */
    private function saveSender(array $overrides = []): TestResponse
    {
        return $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings/sender', array_merge([
            'mailer' => 'log',
            'from_address' => 'hello@example.com',
            'from_name' => 'Trava Salon',
        ], $overrides));
    }

    public function test_super_admin_can_view_the_overview(): void
    {
        $this->saveSmtp();
        $this->saveGraph();

        $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/email-settings')
            ->assertOk()
            ->assertSee('Send test email')
            ->assertSee('smtp.example.com')
            ->assertSee('contoso.onmicrosoft.com')
            ->assertSee('22222222-2222-2222-2222-222222222222');
    }

    public function test_overview_links_to_each_section_edit_page(): void
    {
        $response = $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/email-settings');

        $response->assertOk()
            ->assertSee('/email-settings/sender/edit', false)
            ->assertSee('/email-settings/smtp/edit', false)
            ->assertSee('/email-settings/graph/edit', false);
    }

    public function test_overview_marks_the_active_mailer(): void
    {
        $this->saveGraph();
        $this->saveSender(['mailer' => 'graph']);

        $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/email-settings')
            ->assertOk()
            ->assertSee('Microsoft 365 (Graph)')
            ->assertSee('Active');
    }

    public function test_each_edit_page_renders(): void
    {
        foreach (['sender', 'smtp', 'graph'] as $section) {
            $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin("/email-settings/{$section}/edit")->assertOk();
        }
    }

    public function test_guest_is_redirected_from_every_email_settings_page(): void
    {
        foreach (['', '/sender/edit', '/smtp/edit', '/graph/edit'] as $path) {
            $this->getFromSuperAdmin("/email-settings{$path}")->assertRedirect();
        }
    }

    public function test_guest_cannot_update_any_section(): void
    {
        $this->putToSuperAdmin('/email-settings/smtp', ['host' => 'x.example.com', 'port' => 25, 'encryption' => 'none'])->assertRedirect();
        $this->putToSuperAdmin('/email-settings/graph', ['tenant_id' => 't', 'client_id' => '22222222-2222-2222-2222-222222222222', 'client_secret' => 's'])->assertRedirect();
        $this->putToSuperAdmin('/email-settings/sender', ['mailer' => 'log', 'from_address' => 'a@example.com'])->assertRedirect();

        $this->assertDatabaseMissing('platform_settings', ['key' => PlatformSettingsService::MailHost]);
        $this->assertDatabaseMissing('platform_settings', ['key' => PlatformSettingsService::MailGraphClientId]);
        $this->assertDatabaseMissing('platform_settings', ['key' => PlatformSettingsService::MailMailer]);
    }

    public function test_super_admin_can_save_smtp_settings(): void
    {
        $this->saveSmtp()->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('platform_settings', ['key' => PlatformSettingsService::MailHost, 'value' => 'smtp.example.com']);
        $this->assertDatabaseHas('super_admin_activity_logs', ['action' => 'email_settings.updated']);
    }

    public function test_activity_log_never_contains_the_smtp_password(): void
    {
        $this->saveSmtp();

        $this->assertSame(1, SuperAdminActivityLog::query()->where('action', 'email_settings.updated')->count());
        $this->assertSame(0, SuperAdminActivityLog::query()->where('description', 'like', '%top-secret-pass%')->count());
    }

    public function test_smtp_password_is_never_rendered_back(): void
    {
        $this->saveSmtp();

        $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/email-settings/smtp/edit')
            ->assertOk()
            ->assertDontSee('top-secret-pass')
            ->assertSee('Password saved');

        $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/email-settings')->assertDontSee('top-secret-pass');
    }

    public function test_blank_smtp_password_keeps_the_existing_one(): void
    {
        $this->saveSmtp();

        $this->saveSmtp(['password' => '', 'host' => 'smtp2.example.com']);

        $stored = app(PlatformSettingsService::class)->get(PlatformSettingsService::MailPassword);
        $this->assertSame('top-secret-pass', Crypt::decryptString($stored));
        $this->assertSame('smtp2.example.com', app(PlatformSettingsService::class)->get(PlatformSettingsService::MailHost));
    }

    public function test_smtp_validation_rejects_bad_port_and_missing_host(): void
    {
        $this->saveSmtp(['port' => 70000])->assertSessionHasErrors('port');
        $this->saveSmtp(['host' => ''])->assertSessionHasErrors('host');
    }

    public function test_super_admin_can_save_graph_settings(): void
    {
        $this->saveGraph()->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('platform_settings', ['key' => PlatformSettingsService::MailGraphTenantId, 'value' => 'contoso.onmicrosoft.com']);
        $this->assertDatabaseHas('platform_settings', ['key' => PlatformSettingsService::MailGraphClientId, 'value' => '22222222-2222-2222-2222-222222222222']);
    }

    public function test_graph_secret_is_encrypted_never_rendered_and_never_logged(): void
    {
        $this->saveGraph();

        $stored = app(PlatformSettingsService::class)->get(PlatformSettingsService::MailGraphClientSecret);
        $this->assertSame('graph-top-secret', Crypt::decryptString($stored));

        $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/email-settings/graph/edit')
            ->assertOk()
            ->assertDontSee('graph-top-secret')
            ->assertSee('Secret saved');

        $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/email-settings')->assertDontSee('graph-top-secret');
        $this->assertSame(0, SuperAdminActivityLog::query()->where('description', 'like', '%graph-top-secret%')->count());
    }

    public function test_blank_graph_secret_keeps_the_saved_one(): void
    {
        $this->saveGraph();

        $this->saveGraph(['client_secret' => ''])->assertSessionHasNoErrors();

        $stored = app(PlatformSettingsService::class)->get(PlatformSettingsService::MailGraphClientSecret);
        $this->assertSame('graph-top-secret', Crypt::decryptString($stored));
    }

    public function test_graph_requires_tenant_client_and_first_time_secret(): void
    {
        $this->saveGraph(['tenant_id' => '', 'client_id' => '', 'client_secret' => ''])
            ->assertSessionHasErrors(['tenant_id', 'client_id', 'client_secret']);
    }

    public function test_graph_rejects_malformed_tenant_and_client_ids(): void
    {
        $this->saveGraph(['tenant_id' => 'evil.com/../x?y', 'client_id' => 'not-a-guid'])
            ->assertSessionHasErrors(['tenant_id', 'client_id']);
    }

    public function test_sender_can_switch_to_log_and_saves_the_from_address(): void
    {
        $this->saveSender(['mailer' => 'log'])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('platform_settings', ['key' => PlatformSettingsService::MailMailer, 'value' => 'log']);
        $this->assertDatabaseHas('platform_settings', ['key' => PlatformSettingsService::MailFromAddress, 'value' => 'hello@example.com']);
    }

    public function test_sender_can_activate_graph_once_it_is_set_up(): void
    {
        $this->saveGraph();

        $this->saveSender(['mailer' => 'graph'])->assertSessionHasNoErrors();

        $this->assertSame('graph', app(PlatformSettingsService::class)->get(PlatformSettingsService::MailMailer));
    }

    public function test_sender_cannot_activate_graph_before_it_is_set_up(): void
    {
        $this->saveSender(['mailer' => 'graph'])->assertSessionHasErrors('mailer');

        $this->assertDatabaseMissing('platform_settings', ['key' => PlatformSettingsService::MailMailer, 'value' => 'graph']);
    }

    public function test_sender_cannot_activate_smtp_before_it_is_set_up(): void
    {
        $this->saveSender(['mailer' => 'smtp'])->assertSessionHasErrors('mailer');
    }

    public function test_sender_validates_the_from_address(): void
    {
        $this->saveSender(['from_address' => 'nope'])->assertSessionHasErrors('from_address');
    }

    public function test_test_email_success_shows_confirmation(): void
    {
        $this->saveSender(['mailer' => 'log']);

        $response = $this->actingAs($this->admin, 'super_admin')->postToSuperAdmin('/email-settings/test', ['test_recipient' => 'owner@example.com']);

        $response->assertRedirect()->assertSessionHas('status', 'Test email sent to owner@example.com.');
    }

    public function test_test_email_failure_shows_the_smtp_error(): void
    {
        $this->saveSmtp(['host' => '127.0.0.1', 'port' => 1, 'encryption' => 'none']);
        $this->saveSender(['mailer' => 'smtp']);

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

        $this->saveSender(['mailer' => 'log']);

        $this->assertSame('log', $service->stored()[PlatformSettingsService::MailMailer]);
    }
}
