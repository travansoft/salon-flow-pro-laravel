<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    case PendingVerification = 'pending_verification';
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Locked = 'locked';
    case Canceled = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::PendingVerification => 'Pending verification',
            self::Trialing => 'Free trial',
            self::Active => 'Active',
            self::PastDue => 'Past due',
            self::Locked => 'Locked',
            self::Canceled => 'Canceled',
        };
    }

    public function pill(): string
    {
        return match ($this) {
            self::Active => 'sfp-pill-green',
            self::Trialing => 'sfp-pill-blue',
            self::PastDue => 'sfp-pill-amber',
            self::Locked, self::Canceled => 'sfp-pill-red',
            self::PendingVerification => 'sfp-pill-neutral',
        };
    }

    public function allowsWrites(): bool
    {
        return in_array($this, [self::Trialing, self::Active, self::PastDue], true);
    }
}
