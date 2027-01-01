<?php

namespace App\Models;

use App\Enums\CatalogItemType;
use App\Models\Scopes\BranchScope;
use App\Models\Scopes\TenantScope;
use Carbon\CarbonInterface;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['tenant_id', 'branch_id', 'name', 'code', 'category_id', 'price', 'requires_rate_confirmation', 'duration_minutes', 'is_active', 'is_combo', 'restrict_staff', 'tax_rate', 'hsn_sac_code'])]
#[ScopedBy([TenantScope::class, BranchScope::class])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory, SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'is_combo' => 'boolean',
            'restrict_staff' => 'boolean',
            'requires_rate_confirmation' => 'boolean',
            'tax_rate' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return BelongsTo<Branch, $this> */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** @return BelongsTo<ServiceCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    /** @return BelongsToMany<StaffProfile, $this> */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(StaffProfile::class, 'staff_service');
    }

    /** @return HasMany<ServicePriceHistory, $this> */
    public function priceHistories(): HasMany
    {
        return $this->hasMany(ServicePriceHistory::class);
    }

    /** @return HasMany<ServiceTaxRate, $this> */
    public function taxRates(): HasMany
    {
        return $this->hasMany(ServiceTaxRate::class)->orderByDesc('effective_from')->orderByDesc('id');
    }

    /** @return HasMany<ServiceComboItem, $this> */
    public function comboItems(): HasMany
    {
        return $this->hasMany(ServiceComboItem::class, 'combo_service_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<ServiceComboItem, $this> */
    public function includedInCombos(): HasMany
    {
        return $this->hasMany(ServiceComboItem::class, 'component_service_id');
    }

    /** @return BelongsToMany<Product, $this> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'service_product_usages')->withPivot('quantity_used');
    }

    /** @param Builder<Service> $query */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** @param Builder<Service> $query */
    public function scopeOfType(Builder $query, CatalogItemType $type): Builder
    {
        if ($type === CatalogItemType::Product) {
            return $query->whereHas('category', fn (Builder $category) => $category->withTrashed()->where('type', CatalogItemType::Product->value));
        }

        return $query->whereDoesntHave('category', fn (Builder $category) => $category->withTrashed()->where('type', CatalogItemType::Product->value));
    }

    public function type(): CatalogItemType
    {
        return $this->category?->type ?? CatalogItemType::Service;
    }

    public function isProduct(): bool
    {
        return $this->type() === CatalogItemType::Product;
    }

    /** @param Builder<Service> $query */
    public function scopeWithCode(Builder $query, string $code): Builder
    {
        return $query->where('code', $code);
    }

    /** @param Builder<Service> $query */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $needle = '%'.mb_strtolower($term).'%';

        return $query->where(function (Builder $query) use ($needle): void {
            $query->whereRaw('LOWER(name) LIKE ?', [$needle])
                ->orWhereRaw('LOWER(code) LIKE ?', [$needle]);
        });
    }

    /**
     * The dated rate in force on the given day, else the item's own rate.
     * Null means the salon's default applies.
     */
    public function taxRateOn(?CarbonInterface $date = null): ?string
    {
        $day = ($date ?? now())->toDateString();
        $dated = $this->taxRates->first(fn (ServiceTaxRate $rate): bool => $rate->effective_from->toDateString() <= $day);
        $rate = $dated?->tax_rate ?? $this->tax_rate;

        return $rate === null ? null : (string) $rate;
    }

    public function effectiveTaxRate(float $tenantDefaultGstRate, ?CarbonInterface $date = null): string
    {
        return $this->taxRateOn($date) ?? (string) $tenantDefaultGstRate;
    }

    /**
     * Service::price is stored GST-inclusive, so this is the price itself.
     * Kept as a named accessor so call sites read clearly and don't need to
     * know that price is already tax-inclusive.
     */
    public function priceInclusiveOfTax(float $tenantDefaultGstRate): string
    {
        return (string) $this->price;
    }

    /**
     * Derives the GST-exclusive base price from the stored inclusive price,
     * for display only (e.g. "Base price + GST = inclusive"). Billing never
     * uses this directly — it re-derives the exclusive amount from the
     * inclusive line total to avoid rounding a per-unit price twice.
     */
    public function exclusivePriceForDisplay(float $tenantDefaultGstRate): string
    {
        $rate = $this->effectiveTaxRate($tenantDefaultGstRate);

        return bcdiv((string) $this->price, bcadd('1', bcdiv($rate, '100', 4), 4), 2);
    }
}
