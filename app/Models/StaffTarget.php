<?php

namespace App\Models;

use App\Enums\CatalogItemType;
use App\Models\Scopes\TenantScope;
use Database\Factories\StaffTargetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tenant_id', 'staff_profile_id', 'type', 'month', 'target_amount'])]
#[ScopedBy([TenantScope::class])]
class StaffTarget extends Model
{
    /** @use HasFactory<StaffTargetFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => CatalogItemType::class,
            'month' => 'date:Y-m-d',
            'target_amount' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<StaffProfile, $this> */
    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class);
    }
}
