<?php

namespace App\Repositories\Contracts;

use App\Models\GatewayRefund;
use App\Models\GatewayTransaction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface GatewayTransactionRepositoryInterface
{
    /** @param array<string, mixed> $data */
    public function create(array $data): GatewayTransaction;

    public function findById(int $id): ?GatewayTransaction;

    public function findByOrderId(string $orderId): ?GatewayTransaction;

    public function findForUpdate(int $id): ?GatewayTransaction;

    /** @param array<string, mixed> $data */
    public function update(GatewayTransaction $transaction, array $data): GatewayTransaction;

    /** @return Collection<int, GatewayTransaction> */
    public function forTenant(int $tenantId, int $limit = 20): Collection;

    /**
     * @param  array{status?: ?string, gateway?: ?string, search?: ?string, from?: ?string, to?: ?string}  $filters
     * @return LengthAwarePaginator<int, GatewayTransaction>
     */
    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator;

    /** @return array{count: int, success_count: int, success_amount: float, refunded_amount: float} */
    public function totals(): array;

    /** @param array<string, mixed> $data */
    public function createRefund(array $data): GatewayRefund;

    /** @param array<string, mixed> $data */
    public function updateRefund(GatewayRefund $refund, array $data): GatewayRefund;

    /** @return Collection<int, GatewayRefund> */
    public function pendingRefundsFor(int $transactionId): Collection;

    public function reservedRefundAmount(int $transactionId): float;
}
