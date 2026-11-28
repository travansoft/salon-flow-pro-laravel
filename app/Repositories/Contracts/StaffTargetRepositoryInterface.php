<?php

namespace App\Repositories\Contracts;

use App\Enums\CatalogItemType;
use App\Models\StaffTarget;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

interface StaffTargetRepositoryInterface
{
    /** @return Collection<int, StaffTarget> */
    public function getForMonth(Carbon $month, CatalogItemType $type): Collection;

    public function upsert(int $tenantId, int $staffProfileId, Carbon $month, CatalogItemType $type, string $targetAmount): StaffTarget;

    public function deleteFor(int $staffProfileId, Carbon $month, CatalogItemType $type): void;
}
