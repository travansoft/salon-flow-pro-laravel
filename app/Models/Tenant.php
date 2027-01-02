<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'name',
        'slug',
        'subdomain',
        'custom_domain',
        'is_active',
        'gst_number',
        'gst_state_code',
        'legal_name',
        'address',
        'phone',
        'default_gst_rate',
        'gst_inclusive',
        'short_invoice_number',
        'check_staff_availability',
        'print_logo',
        'ui_logo',
        'max_users',
        'max_branches',
        'plan_id',
        'custom_price',
        'subscription_status',
        'trial_ends_at',
        'launch_offer_at',
        'trial_days',
        'launch_offer_days',
        'subscription_ends_at',
        'owner_email',
        'signup_mode',
        'billing_period',
        'membership_expiry_alert_days',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'gst_inclusive' => true,
        'short_invoice_number' => false,
        'check_staff_availability' => false,
        'subscription_status' => 'active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'default_gst_rate' => 'decimal:2',
            'gst_inclusive' => 'boolean',
            'short_invoice_number' => 'boolean',
            'check_staff_availability' => 'boolean',
            'custom_price' => 'decimal:2',
            'trial_ends_at' => 'datetime',
            'launch_offer_at' => 'datetime',
            'trial_days' => 'integer',
            'launch_offer_days' => 'integer',
            'subscription_ends_at' => 'datetime',
            'subscription_status' => SubscriptionStatus::class,
        ];
    }

    public function userLimit(): int
    {
        return $this->max_users ?? $this->plan?->max_users ?? config('tenancy.limits.max_users');
    }

    public function branchLimit(): int
    {
        return $this->max_branches ?? $this->plan?->max_branches ?? config('tenancy.limits.max_branches');
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<SubscriptionPayment, $this> */
    public function subscriptionPayments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    /** @param Builder<Tenant> $query */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** @param Builder<Tenant> $query */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $needle = '%'.mb_strtolower($term).'%';

        return $query->where(function (Builder $query) use ($needle): void {
            $query->whereRaw('LOWER(name) LIKE ?', [$needle])
                ->orWhereRaw('LOWER(slug) LIKE ?', [$needle])
                ->orWhereRaw('LOWER(subdomain) LIKE ?', [$needle]);
        });
    }
}
