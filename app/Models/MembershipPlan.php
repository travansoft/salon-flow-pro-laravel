<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\MembershipPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['tenant_id', 'name', 'fee', 'duration_years', 'discount_percent', 'applies_to_products', 'stackable', 'active'])]
#[ScopedBy([TenantScope::class])]
class MembershipPlan extends Model
{
    /** @use HasFactory<MembershipPlanFactory> */
    use HasFactory, SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'fee' => 'decimal:2',
            'duration_years' => 'integer',
            'discount_percent' => 'decimal:2',
            'applies_to_products' => 'boolean',
            'stackable' => 'boolean',
            'active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return HasMany<ClientMembership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(ClientMembership::class);
    }

    /** @param Builder<MembershipPlan> $query */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }
}
