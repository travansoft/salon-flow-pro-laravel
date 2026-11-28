<?php

namespace App\Repositories\Eloquent;

use App\Models\BridalEngagement;
use App\Repositories\Contracts\BridalEngagementRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class BridalEngagementRepository implements BridalEngagementRepositoryInterface
{
    public function __construct(private BridalEngagement $model) {}

    public function findById(int $id): ?BridalEngagement
    {
        return $this->model->find($id);
    }

    /** @return Collection<int, BridalEngagement> */
    public function getUpcoming(): Collection
    {
        return $this->model->where('event_date', '>=', now()->toDateString())
            ->with(['client', 'bills'])
            ->orderBy('event_date')
            ->get();
    }

    /** @return LengthAwarePaginator<int, BridalEngagement> */
    public function paginateByScope(string $scope, int $perPage): LengthAwarePaginator
    {
        $today = now()->toDateString();

        $query = $this->model->with(['client', 'bills']);

        return match ($scope) {
            'past' => $query->where('event_date', '<', $today)->orderByDesc('event_date')->paginate($perPage),
            'all' => $query->orderByDesc('event_date')->paginate($perPage),
            default => $query->where('event_date', '>=', $today)->orderBy('event_date')->paginate($perPage),
        };
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): BridalEngagement
    {
        return $this->model->create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(BridalEngagement $engagement, array $data): BridalEngagement
    {
        $engagement->update($data);

        return $engagement;
    }

    public function delete(BridalEngagement $engagement): void
    {
        $engagement->delete();
    }
}
