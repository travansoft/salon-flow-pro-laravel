<?php

namespace App\Repositories\Eloquent;

use App\Models\PaymentRequest;
use App\Models\SubscriptionEvent;
use App\Models\SubscriptionPayment;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class SubscriptionRepository implements SubscriptionRepositoryInterface
{
    public function __construct(
        private SubscriptionEvent $events,
        private SubscriptionPayment $payments,
        private PaymentRequest $paymentRequests,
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

    /** @param array<string, mixed> $data */
    public function createPaymentRequest(array $data): PaymentRequest
    {
        return $this->paymentRequests->create($data);
    }

    public function findPaymentRequest(int $id): ?PaymentRequest
    {
        return $this->paymentRequests->with(['tenant', 'plan'])->find($id);
    }

    /** @param array<string, mixed> $data */
    public function updatePaymentRequest(PaymentRequest $request, array $data): PaymentRequest
    {
        $request->update($data);

        return $request->refresh();
    }

    /** @return Collection<int, PaymentRequest> */
    public function paymentRequestsFor(int $tenantId): Collection
    {
        return $this->paymentRequests->where('tenant_id', $tenantId)->latest('id')->get();
    }

    /** @return LengthAwarePaginator<int, PaymentRequest> */
    public function paginatePaymentRequests(?string $status, int $perPage = 20): LengthAwarePaginator
    {
        return $this->paymentRequests
            ->with(['tenant', 'plan'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate($perPage);
    }

    public function pendingPaymentRequestCount(): int
    {
        return $this->paymentRequests->where('status', 'pending')->count();
    }
}
