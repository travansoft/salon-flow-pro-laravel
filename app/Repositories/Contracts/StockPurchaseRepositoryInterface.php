<?php

namespace App\Repositories\Contracts;

use App\Models\StockPurchase;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface StockPurchaseRepositoryInterface
{
    /** @param array<string, mixed> $data */
    public function create(array $data): StockPurchase;

    /** @return Collection<int, StockPurchase> */
    public function getRecent(int $limit = 100): Collection;

    /** @return LengthAwarePaginator<int, StockPurchase> */
    public function paginateRecent(int $perPage): LengthAwarePaginator;
}
