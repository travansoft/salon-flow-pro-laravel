<?php

namespace App\Models;

use App\Actions\NormalizePhone;
use App\Models\Scopes\TenantScope;
use Database\Factories\ClientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['tenant_id', 'name', 'phone', 'email', 'family_link', 'notes', 'is_frequent_no_show', 'gst_number'])]
#[ScopedBy([TenantScope::class])]
class Client extends Model
{
    /** @use HasFactory<ClientFactory> */
    use HasFactory, SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_frequent_no_show' => 'boolean',
        ];
    }

    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $value): string => app(NormalizePhone::class)->handle($value));
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /** @return HasMany<Bill, $this> */
    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    /** @param Builder<Client> $query */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $needle = '%'.mb_strtolower($term).'%';
        $digits = preg_replace('/\D+/', '', preg_replace('/^\s*\+\d{1,3}[\s-]*/', '', $term) ?? '') ?? '';

        return $query->where(function (Builder $query) use ($needle, $digits): void {
            $query->whereRaw('LOWER(name) LIKE ?', [$needle]);

            if ($digits !== '') {
                $query->orWhere('phone', 'like', "%{$digits}%");
            }
        });
    }
}
