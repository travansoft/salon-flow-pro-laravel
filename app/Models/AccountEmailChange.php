<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\AccountEmailChangeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['platform_admin_id', 'platform_admin_name', 'tenant_id', 'user_id', 'old_email', 'new_email', 'checked_phone', 'second_check_type', 'second_check_value', 'note'])]
#[ScopedBy([TenantScope::class])]
class AccountEmailChange extends Model
{
    /** @use HasFactory<AccountEmailChangeFactory> */
    use HasFactory;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Tenant, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
