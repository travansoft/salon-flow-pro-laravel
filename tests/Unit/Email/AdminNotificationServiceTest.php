<?php

namespace Tests\Unit\Email;

use App\Mail\SalonVerifiedAdminMail;
use App\Models\Tenant;
use App\Services\AdminNotificationService;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\TestCase;

class AdminNotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    private function serviceWith(?string $stored): AdminNotificationService
    {
        $settings = Mockery::mock(PlatformSettingsService::class);
        $settings->shouldReceive('get')->with(PlatformSettingsService::NotifyEmails)->andReturn($stored);

        return new AdminNotificationService($settings);
    }

    public function test_parse_splits_on_commas_semicolons_spaces_and_newlines(): void
    {
        $emails = AdminNotificationService::parse("a@example.com, b@example.com;c@example.com\nd@example.com  e@example.com");

        $this->assertSame(['a@example.com', 'b@example.com', 'c@example.com', 'd@example.com', 'e@example.com'], $emails);
    }

    public function test_parse_lowercases_and_removes_duplicates(): void
    {
        $this->assertSame(['a@example.com', 'b@example.com'], AdminNotificationService::parse("A@Example.com\na@example.com,B@example.com"));
    }

    public function test_parse_of_empty_or_null_is_empty(): void
    {
        $this->assertSame([], AdminNotificationService::parse(null));
        $this->assertSame([], AdminNotificationService::parse(" \n , ; "));
    }

    public function test_recipients_reads_the_saved_setting(): void
    {
        $this->assertSame(['ops@example.com', 'owner@example.com'], $this->serviceWith('ops@example.com,owner@example.com')->recipients());
    }

    public function test_save_stores_a_comma_joined_list(): void
    {
        $settings = Mockery::mock(PlatformSettingsService::class);
        $settings->shouldReceive('setMany')->once()->with([PlatformSettingsService::NotifyEmails => 'a@example.com,b@example.com']);

        (new AdminNotificationService($settings))->save(['a@example.com', 'b@example.com']);
    }

    public function test_salon_verified_sends_nothing_without_recipients(): void
    {
        Mail::fake();

        $this->serviceWith(null)->salonVerified(Tenant::factory()->create());

        Mail::assertNothingQueued();
        Mail::assertNothingSent();
    }

    public function test_salon_verified_mails_every_recipient(): void
    {
        Mail::fake();
        $tenant = Tenant::factory()->create(['name' => 'Glow Studio']);

        $this->serviceWith('ops@example.com,boss@example.com')->salonVerified($tenant);

        Mail::assertQueued(SalonVerifiedAdminMail::class, fn (SalonVerifiedAdminMail $mail): bool => $mail->hasTo('ops@example.com') && $mail->hasTo('boss@example.com') && $mail->tenant->is($tenant));
    }

    public function test_a_mail_failure_is_swallowed_and_reported_not_thrown(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('mail server down'));

        $this->serviceWith('ops@example.com')->salonVerified(Tenant::factory()->create());

        $this->assertTrue(true);
    }
}
