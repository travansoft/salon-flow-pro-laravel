<?php

namespace Tests\Integration\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Mail\SubscriptionExpiringMail;
use App\Models\Tenant;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ExpireTrialsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    private function trialingTenant(int $daysLeft, string $email = 'owner@example.com'): Tenant
    {
        return Tenant::factory()->create([
            'subscription_status' => SubscriptionStatus::Trialing,
            'trial_ends_at' => now()->addDays($daysLeft)->subHour(),
            'owner_email' => $email,
        ]);
    }

    public function test_command_locks_tenants_whose_trial_has_ended(): void
    {
        $expired = Tenant::factory()->create([
            'subscription_status' => SubscriptionStatus::Trialing,
            'trial_ends_at' => now()->subDay(),
        ]);

        $this->artisan('subscriptions:expire-trials')->assertSuccessful();

        $this->assertSame(SubscriptionStatus::Locked, $expired->refresh()->subscription_status);
        $this->assertDatabaseHas('subscription_events', ['tenant_id' => $expired->id, 'type' => 'locked']);
    }

    public function test_command_locks_paid_tenant_after_subscription_end(): void
    {
        $tenant = Tenant::factory()->create([
            'subscription_status' => SubscriptionStatus::Active,
            'subscription_ends_at' => now()->subHour(),
        ]);

        $this->artisan('subscriptions:expire-trials');

        $this->assertSame(SubscriptionStatus::Locked, $tenant->refresh()->subscription_status);
    }

    public function test_command_never_locks_active_tenants_without_an_end_date(): void
    {
        $tenant = Tenant::factory()->create();

        $this->artisan('subscriptions:expire-trials');

        $this->assertSame(SubscriptionStatus::Active, $tenant->refresh()->subscription_status);
    }

    public function test_seven_day_reminder_is_sent_once(): void
    {
        $tenant = $this->trialingTenant(7);

        $this->artisan('subscriptions:expire-trials');
        $this->artisan('subscriptions:expire-trials');

        Mail::assertQueued(SubscriptionExpiringMail::class, 1);
        Mail::assertQueued(SubscriptionExpiringMail::class, fn (SubscriptionExpiringMail $mail): bool => $mail->hasTo('owner@example.com') && $mail->daysLeft === 7);
        $this->assertDatabaseHas('subscription_events', ['tenant_id' => $tenant->id, 'type' => 'reminder_7']);
    }

    public function test_two_day_reminder_is_sent_once_after_the_seven_day_one(): void
    {
        $tenant = $this->trialingTenant(7);
        $this->artisan('subscriptions:expire-trials');

        $this->travel(5)->days();
        $this->artisan('subscriptions:expire-trials');
        $this->artisan('subscriptions:expire-trials');

        Mail::assertQueued(SubscriptionExpiringMail::class, 2);
        $this->assertDatabaseHas('subscription_events', ['tenant_id' => $tenant->id, 'type' => 'reminder_2']);
    }

    public function test_no_reminder_when_more_than_seven_days_remain(): void
    {
        $this->trialingTenant(10);

        $this->artisan('subscriptions:expire-trials');

        Mail::assertNothingQueued();
    }

    public function test_reminder_is_sent_again_for_a_new_validity_period(): void
    {
        $tenant = $this->trialingTenant(7);
        $this->artisan('subscriptions:expire-trials');

        $tenant->update(['trial_ends_at' => now()->addDays(7)->subHour()->addDays(30)]);
        $this->travel(30)->days();
        $this->artisan('subscriptions:expire-trials');

        Mail::assertQueued(SubscriptionExpiringMail::class, 2);
    }

    public function test_tenants_without_owner_email_or_already_locked_get_no_reminder(): void
    {
        Tenant::factory()->create([
            'subscription_status' => SubscriptionStatus::Trialing,
            'trial_ends_at' => now()->addDays(5),
            'owner_email' => null,
        ]);
        Tenant::factory()->create([
            'subscription_status' => SubscriptionStatus::Locked,
            'trial_ends_at' => now()->addDays(5),
            'owner_email' => 'locked@example.com',
        ]);

        $this->artisan('subscriptions:expire-trials');

        Mail::assertNothingQueued();
    }

    public function test_command_is_scheduled_daily(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event): bool => str_contains($event->command, 'subscriptions:expire-trials'));

        $this->assertCount(1, $events);
        $this->assertSame('0 2 * * *', $events->first()->expression);
    }

    public function test_command_reports_summary(): void
    {
        $this->trialingTenant(7);

        $this->artisan('subscriptions:expire-trials')->expectsOutputToContain('queued 1 reminder')->assertSuccessful();
    }
}
