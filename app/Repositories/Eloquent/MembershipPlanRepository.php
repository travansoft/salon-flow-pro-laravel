<?php

namespace App\Repositories\Eloquent;

use App\Models\MembershipPlan;
use App\Repositories\Contracts\MembershipPlanRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class MembershipPlanRepository implements MembershipPlanRepositoryInterface
{
    public function __construct(private MembershipPlan $model) {}

    public function findById(int $id): ?MembershipPlan
    {
        return $this->model->find($id);
    }

    /** @return Collection<int, MembershipPlan> */
    public function getAll(): Collection
    {
        return $this->model->orderBy('name')->get();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): MembershipPlan
    {
        return $this->model->create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(MembershipPlan $plan, array $data): MembershipPlan
    {
        $plan->update($data);

        return $plan;
    }

    public function delete(MembershipPlan $plan): bool
    {
        return (bool) $plan->delete();
    }
}
