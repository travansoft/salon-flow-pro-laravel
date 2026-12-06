<?php

namespace App\Repositories\Contracts;

use App\Models\SuperAdminActivityLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface SuperAdminActivityLogRepositoryInterface
{
    /** @param array<string, mixed> $data */
    public function create(array $data): SuperAdminActivityLog;

    /** @return Collection<int, SuperAdminActivityLog> */
    public function recentFor(int $platformAdminId, int $limit = 8): Collection;

    /** @return LengthAwarePaginator<int, SuperAdminActivityLog> */
    public function paginateLatest(int $perPage = 25): LengthAwarePaginator;
}
