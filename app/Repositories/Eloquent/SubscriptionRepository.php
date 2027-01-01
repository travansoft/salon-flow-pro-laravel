<?php

namespace App\Repositories\Eloquent;

use App\Models\SubscriptionEvent;
use App\Models\SubscriptionPayment;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class SubscriptionRepository implements SubscriptionRepositoryInterface
{
    public function __construct(
        private SubscriptionEvent $events,
        private SubscriptionPayment $payments,
    ) {}

    /** @param array<string, mixed> $data */
    public function recordEvent(array $data): SubscriptionEvent
    {
        return $this->events->create($data);
    }

    /** @return Collection<int, SubscriptionEvent> */
    public function eventsFor(int $tenantId, int $limit = 50): Collection
    {
        return $this->events->where('tenant_id', $tenantId)->latest('id')->limit($limit)->get();
    }

    public function hasEvent(int $tenantId, string $type, Carbon $endsAt): bool
    {
        return $this->events
            ->where('tenant_id', $tenantId)
            ->where('type', $type)
            ->where('new_ends_at', $endsAt)
            ->exists();
    }

    /** @param array<string, mixed> $data */
    public function createPayment(array $data): SubscriptionPayment
    {
        return $this->payments->create($data);
    }

    /** @return Collection<int, SubscriptionPayment> */
    public function paymentsFor(int $tenantId): Collection
    {
        return $this->payments->where('tenant_id', $tenantId)->latest('id')->get();
    }

    public function tenantHasPayments(int $tenantId): bool
    {
        return $this->payments->where('tenant_id', $tenantId)->exists();
    }

    public function lockedByAdmin(int $tenantId): bool
    {
        return $this->events->where('tenant_id', $tenantId)->where('type', 'locked')->latest('id')->value('platform_admin_id') !== null;
    }
}
