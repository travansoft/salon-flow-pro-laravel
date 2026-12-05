<?php

namespace App\Repositories\Eloquent;

use App\Enums\GatewayRefundStatus;
use App\Enums\GatewayTransactionStatus;
use App\Models\GatewayRefund;
use App\Models\GatewayTransaction;
use App\Repositories\Contracts\GatewayTransactionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class GatewayTransactionRepository implements GatewayTransactionRepositoryInterface
{
    public function __construct(
        private GatewayTransaction $transactions,
        private GatewayRefund $refunds,
    ) {}

    /** @param array<string, mixed> $data */
    public function create(array $data): GatewayTransaction
    {
        return $this->transactions->create($data);
    }

    public function findById(int $id): ?GatewayTransaction
    {
        return $this->transactions->with(['tenant', 'plan', 'refunds'])->find($id);
    }

    public function findByOrderId(string $orderId): ?GatewayTransaction
    {
        return $this->transactions->with(['tenant', 'plan'])->where('order_id', $orderId)->first();
    }

    public function findForUpdate(int $id): ?GatewayTransaction
    {
        return $this->transactions->lockForUpdate()->find($id);
    }

    /** @param array<string, mixed> $data */
    public function update(GatewayTransaction $transaction, array $data): GatewayTransaction
    {
        $transaction->update($data);

        return $transaction;
    }

    /** @return Collection<int, GatewayTransaction> */
    public function forTenant(int $tenantId, int $limit = 20): Collection
    {
        return $this->transactions
            ->with('plan')
            ->where('tenant_id', $tenantId)
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  array{status?: ?string, gateway?: ?string, search?: ?string, from?: ?string, to?: ?string}  $filters
     * @return LengthAwarePaginator<int, GatewayTransaction>
     */
    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $search = $filters['search'] ?? null;

        return $this->transactions
            ->with(['tenant', 'plan'])
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['gateway'] ?? null, fn ($query, string $gateway) => $query->where('gateway', $gateway))
            ->when($filters['from'] ?? null, fn ($query, string $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, string $to) => $query->whereDate('created_at', '<=', $to))
            ->when($search, function ($query, string $search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('order_id', 'like', "%{$search}%")
                        ->orWhere('gateway_txn_id', 'like', "%{$search}%")
                        ->orWhere('bank_txn_id', 'like', "%{$search}%")
                        ->orWhereHas('tenant', fn ($tenant) => $tenant->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('id')
            ->paginate($perPage);
    }

    /** @return array{count: int, success_count: int, success_amount: float, refunded_amount: float} */
    public function totals(): array
    {
        $success = $this->transactions->where('status', GatewayTransactionStatus::Success->value);

        return [
            'count' => $this->transactions->count(),
            'success_count' => (clone $success)->count(),
            'success_amount' => (float) (clone $success)->sum('amount'),
            'refunded_amount' => (float) $this->transactions->sum('refunded_amount'),
        ];
    }

    /** @param array<string, mixed> $data */
    public function createRefund(array $data): GatewayRefund
    {
        return $this->refunds->create($data);
    }

    /** @param array<string, mixed> $data */
    public function updateRefund(GatewayRefund $refund, array $data): GatewayRefund
    {
        $refund->update($data);

        return $refund;
    }

    /** @return Collection<int, GatewayRefund> */
    public function pendingRefundsFor(int $transactionId): Collection
    {
        return $this->refunds
            ->where('gateway_transaction_id', $transactionId)
            ->where('status', GatewayRefundStatus::Pending->value)
            ->get();
    }

    public function reservedRefundAmount(int $transactionId): float
    {
        return (float) $this->refunds
            ->where('gateway_transaction_id', $transactionId)
            ->whereIn('status', [GatewayRefundStatus::Pending->value, GatewayRefundStatus::Success->value])
            ->sum('amount');
    }
}
