<?php

namespace App\Repositories\Eloquent;

use App\Models\SuperAdminActivityLog;
use App\Repositories\Contracts\SuperAdminActivityLogRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class SuperAdminActivityLogRepository implements SuperAdminActivityLogRepositoryInterface
{
    public function __construct(private SuperAdminActivityLog $model) {}

    /** @param array<string, mixed> $data */
    public function create(array $data): SuperAdminActivityLog
    {
        return $this->model->create($data);
    }

    /** @return Collection<int, SuperAdminActivityLog> */
    public function recentFor(int $platformAdminId, int $limit = 8): Collection
    {
        return $this->model->where('platform_admin_id', $platformAdminId)->latest()->limit($limit)->get();
    }

    /** @return LengthAwarePaginator<int, SuperAdminActivityLog> */
    public function paginateLatest(int $perPage = 25): LengthAwarePaginator
    {
        return $this->model->with('platformAdmin')->latest()->paginate($perPage);
    }
}
