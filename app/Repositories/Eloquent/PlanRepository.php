<?php

namespace App\Repositories\Eloquent;

use App\Models\Plan;
use App\Repositories\Contracts\PlanRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class PlanRepository implements PlanRepositoryInterface
{
    public function __construct(private Plan $model) {}

    public function findById(int $id): ?Plan
    {
        return $this->model->find($id);
    }

    public function findBySlug(string $slug): ?Plan
    {
        return $this->model->where('slug', $slug)->first();
    }

    /** @return Collection<int, Plan> */
    public function getAll(): Collection
    {
        return $this->model->ordered()->get();
    }

    /** @return Collection<int, Plan> */
    public function getActive(): Collection
    {
        return $this->model->active()->ordered()->get();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Plan
    {
        return $this->model->create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(Plan $plan, array $data): Plan
    {
        $plan->update($data);

        return $plan->refresh();
    }

    public function delete(Plan $plan): void
    {
        $plan->delete();
    }

    public function clearFeaturedExcept(Plan $plan): void
    {
        $this->model->where('id', '!=', $plan->id)->where('is_featured', true)->update(['is_featured' => false]);
    }

    public function tenantCount(Plan $plan): int
    {
        return $plan->tenants()->count();
    }
}
