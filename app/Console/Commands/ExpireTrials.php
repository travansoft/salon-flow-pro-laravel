<?php

namespace App\Console\Commands;

use App\Services\SubscriptionReminderService;
use App\Services\SubscriptionService;
use Illuminate\Console\Command;

class ExpireTrials extends Command
{
    /** @var string */
    protected $signature = 'subscriptions:expire-trials';

    /** @var string */
    protected $description = 'Lock tenants whose trial or subscription has ended and email upcoming-expiry reminders';

    public function handle(SubscriptionService $subscriptions, SubscriptionReminderService $reminders): int
    {
        $this->info('Locking tenants whose validity has ended...');

        $locked = $subscriptions->lockExpired();

        $this->info('Sending expiry reminders...');

        $sent = $reminders->sendDue();

        $this->comment("Locked {$locked} tenant(s) and queued {$sent} reminder email(s).");

        return self::SUCCESS;
    }
}
