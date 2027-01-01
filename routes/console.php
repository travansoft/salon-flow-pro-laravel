<?php

use App\Services\Marketing\MarketingSettings;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('reminders:send-due')->everyFiveMinutes();
Schedule::command('subscriptions:expire-trials')->dailyAt('02:00');
// Checked every minute because the time is a setting the operations team can change.
Schedule::command('marketing:sync')->everyMinute()->when(fn (): bool => app(MarketingSettings::class)->syncIsDue())->withoutOverlapping();
