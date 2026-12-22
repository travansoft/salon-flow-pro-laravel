<?php

namespace App\Repositories\Contracts;

use App\Models\MembershipPlan;
use Illuminate\Database\Eloquent\Collection;

interface MembershipPlanRepositoryInterface
{
    public function findById(int $id): ?MembershipPlan;

    /** @return Collection<int, MembershipPlan> */
    public function getAll(): Collection;

    /** @param array<string, mixed> $data */
    public function create(array $data): MembershipPlan;

    /** @param array<string, mixed> $data */
    public function update(MembershipPlan $plan, array $data): MembershipPlan;

    public function delete(MembershipPlan $plan): bool;
}
