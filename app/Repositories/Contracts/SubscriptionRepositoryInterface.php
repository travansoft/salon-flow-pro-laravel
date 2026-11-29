<?php

namespace App\Repositories\Contracts;

use App\Models\PaymentRequest;
use App\Models\SubscriptionEvent;
use App\Models\SubscriptionPayment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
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

    /** @param array<string, mixed> $data */
    public function createPaymentRequest(array $data): PaymentRequest;

    public function findPaymentRequest(int $id): ?PaymentRequest;

    /** @param array<string, mixed> $data */
    public function updatePaymentRequest(PaymentRequest $request, array $data): PaymentRequest;

    /** @return Collection<int, PaymentRequest> */
    public function paymentRequestsFor(int $tenantId): Collection;

    /** @return LengthAwarePaginator<int, PaymentRequest> */
    public function paginatePaymentRequests(?string $status, int $perPage = 20): LengthAwarePaginator;

    public function pendingPaymentRequestCount(): int;
}
