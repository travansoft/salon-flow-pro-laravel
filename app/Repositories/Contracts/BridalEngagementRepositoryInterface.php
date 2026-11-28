<?php

namespace App\Repositories\Contracts;

use App\Models\BridalEngagement;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface BridalEngagementRepositoryInterface
{
    public function findById(int $id): ?BridalEngagement;

    /** @return Collection<int, BridalEngagement> */
    public function getUpcoming(): Collection;

    /** @return LengthAwarePaginator<int, BridalEngagement> */
    public function paginateByScope(string $scope, int $perPage): LengthAwarePaginator;

    /** @param array<string, mixed> $data */
    public function create(array $data): BridalEngagement;

    /** @param array<string, mixed> $data */
    public function update(BridalEngagement $engagement, array $data): BridalEngagement;

    public function delete(BridalEngagement $engagement): void;
}
