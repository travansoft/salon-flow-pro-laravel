<?php

namespace App\Repositories\Eloquent;

use App\Enums\CatalogItemType;
use App\Models\StaffTarget;
use App\Repositories\Contracts\StaffTargetRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class StaffTargetRepository implements StaffTargetRepositoryInterface
{
    public function __construct(private StaffTarget $model) {}

    /** @return Collection<int, StaffTarget> */
    public function getForMonth(Carbon $month, CatalogItemType $type): Collection
    {
        return $this->model
            ->where('type', $type->value)
            ->whereDate('month', $month->copy()->startOfMonth()->toDateString())
            ->get();
    }

    public function upsert(int $tenantId, int $staffProfileId, Carbon $month, CatalogItemType $type, string $targetAmount): StaffTarget
    {
        return $this->model->updateOrCreate(
            [
                'tenant_id' => $tenantId,
                'staff_profile_id' => $staffProfileId,
                'type' => $type->value,
                'month' => $month->copy()->startOfMonth()->toDateString(),
            ],
            ['target_amount' => $targetAmount],
        );
    }

    public function deleteFor(int $staffProfileId, Carbon $month, CatalogItemType $type): void
    {
        $this->model
            ->where('staff_profile_id', $staffProfileId)
            ->where('type', $type->value)
            ->whereDate('month', $month->copy()->startOfMonth()->toDateString())
            ->delete();
    }
}
