<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Mail\SubscriptionExpiringMail;
use App\Models\Tenant;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Support\Facades\Mail;

class SubscriptionReminderService
{
    /** @var array<string, array{min: int, max: int}> */
    private const Windows = [
        'reminder_7' => ['min' => 3, 'max' => 7],
        'reminder_2' => ['min' => 1, 'max' => 2],
    ];

    public function __construct(
        private TenantRepositoryInterface $tenants,
        private SubscriptionRepositoryInterface $subscriptionRepository,
        private SubscriptionService $subscriptions,
        private SalonSubscriptionService $salonSubscriptions,
    ) {}

    /** @return int number of reminder emails queued */
    public function sendDue(): int
    {
        $sent = 0;

        foreach ($this->tenants->getAllActive() as $tenant) {
            $sent += $this->remind($tenant) ? 1 : 0;
        }

        return $sent;
    }

    private function remind(Tenant $tenant): bool
    {
        if ($tenant->owner_email === null) {
            return false;
        }

        if (! in_array($tenant->subscription_status, [SubscriptionStatus::Trialing, SubscriptionStatus::Active], true)) {
            return false;
        }

        $validUntil = $this->subscriptions->validUntil($tenant);

        if ($validUntil === null || $validUntil->isPast()) {
            return false;
        }

        $daysLeft = $this->subscriptions->daysLeft($tenant);
        $type = $this->dueType($daysLeft);

        if ($type === null) {
            return false;
        }

        if ($this->subscriptionRepository->hasEvent($tenant->id, $type, $validUntil)) {
            return false;
        }

        Mail::to($tenant->owner_email)->send(new SubscriptionExpiringMail(
            $tenant,
            $daysLeft,
            $validUntil->format('d M Y'),
            $this->salonSubscriptions->renewUrl($tenant),
        ));

        $this->subscriptionRepository->recordEvent([
            'tenant_id' => $tenant->id,
            'type' => $type,
            'new_ends_at' => $validUntil,
            'reason' => "Reminder sent with {$daysLeft} day(s) left",
        ]);

        return true;
    }

    private function dueType(?int $daysLeft): ?string
    {
        if ($daysLeft === null) {
            return null;
        }

        foreach (self::Windows as $type => $window) {
            if ($daysLeft >= $window['min'] && $daysLeft <= $window['max']) {
                return $type;
            }
        }

        return null;
    }
}
