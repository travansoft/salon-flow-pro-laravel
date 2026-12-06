<?php

namespace App\Repositories\Contracts;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Collection;

interface PlanRepositoryInterface
{
    public function findById(int $id): ?Plan;

    public function findBySlug(string $slug): ?Plan;

    /** @return Collection<int, Plan> */
    public function getAll(): Collection;

    /** @return Collection<int, Plan> */
    public function getActive(): Collection;

    /** @param array<string, mixed> $data */
    public function create(array $data): Plan;

    /** @param array<string, mixed> $data */
    public function update(Plan $plan, array $data): Plan;

    public function delete(Plan $plan): void;

    public function clearFeaturedExcept(Plan $plan): void;

    public function tenantCount(Plan $plan): int;
}
