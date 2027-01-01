<?php

namespace App\Repositories\Contracts;

use App\Models\SubscriptionEvent;
use App\Models\SubscriptionPayment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

interface SubscriptionRepositoryInterface
{
    /** @param array<string, mixed> $data */
    public function recordEvent(array $data): SubscriptionEvent;

    /** @return Collection<int, SubscriptionEvent> */
    public function eventsFor(int $tenantId, int $limit = 50): Collection;

    public function hasEvent(int $tenantId, string $type, Carbon $endsAt): bool;

    /** @param array<string, mixed> $data */
    public function createPayment(array $data): SubscriptionPayment;

    /** @return Collection<int, SubscriptionPayment> */
    public function paymentsFor(int $tenantId): Collection;

    public function tenantHasPayments(int $tenantId): bool;

    /** Whether the most recent lock was made by a platform admin rather than by expiry. */
    public function lockedByAdmin(int $tenantId): bool;
}
