<?php

namespace Tests\Feature\Email;

use App\Models\PlatformAdmin;
use App\Services\AdminNotificationService;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\ActsAsSuperAdmin;
use Tests\TestCase;

class AdminNotificationSettingsTest extends TestCase
{
    use ActsAsSuperAdmin, RefreshDatabase;

    private PlatformAdmin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpMainDomain();
        $this->admin = PlatformAdmin::factory()->create();
    }

    private function save(string $emails): TestResponse
    {
        return $this->actingAs($this->admin, 'super_admin')->putToSuperAdmin('/email-settings/notifications', ['emails' => $emails]);
    }

    public function test_super_admin_can_open_the_edit_page(): void
    {
        $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/email-settings/notifications/edit')
            ->assertOk()
            ->assertSee('Admin notification emails');
    }

    public function test_super_admin_can_save_a_list_of_emails(): void
    {
        $this->save("Ops@Example.com\nboss@example.com, ops@example.com")->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('ops@example.com,boss@example.com', app(PlatformSettingsService::class)->get(PlatformSettingsService::NotifyEmails));
        $this->assertSame(['ops@example.com', 'boss@example.com'], app(AdminNotificationService::class)->recipients());
    }

    public function test_saved_emails_show_on_the_overview_and_edit_page(): void
    {
        $this->save('ops@example.com');

        $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/email-settings')->assertOk()->assertSee('ops@example.com');
        $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/email-settings/notifications/edit')->assertSee('ops@example.com');
    }

    public function test_overview_says_nobody_is_notified_when_the_list_is_empty(): void
    {
        $this->actingAs($this->admin, 'super_admin')->getFromSuperAdmin('/email-settings')->assertSee('Nobody is notified');
    }

    public function test_an_empty_list_turns_notifications_off(): void
    {
        $this->save('ops@example.com');

        $this->save('')->assertSessionHasNoErrors();

        $this->assertSame([], app(AdminNotificationService::class)->recipients());
    }

    public function test_an_invalid_email_is_rejected_and_nothing_is_saved(): void
    {
        $this->save("ops@example.com\nnot-an-email")->assertSessionHasErrors('emails');

        $this->assertSame([], app(AdminNotificationService::class)->recipients());
    }

    public function test_more_than_twenty_emails_are_rejected(): void
    {
        $emails = collect(range(1, 21))->map(fn (int $number): string => "user{$number}@example.com")->implode("\n");

        $this->save($emails)->assertSessionHasErrors('emails');
    }

    public function test_saving_is_recorded_in_the_activity_log(): void
    {
        $this->save("a@example.com\nb@example.com");

        $this->assertDatabaseHas('super_admin_activity_logs', ['action' => 'email_settings.notifications_updated']);
    }

    public function test_guest_cannot_view_or_change_the_list(): void
    {
        $this->getFromSuperAdmin('/email-settings/notifications/edit')->assertRedirect();
        $this->putToSuperAdmin('/email-settings/notifications', ['emails' => 'x@example.com'])->assertRedirect();

        $this->assertSame([], app(AdminNotificationService::class)->recipients());
    }
}
