<?php

namespace App\Repositories\Eloquent;

use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Contracts\TenantUserRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantUserRepository implements TenantUserRepositoryInterface
{
    public function __construct(private User $model) {}

    public function findById(int $id): ?User
    {
        return $this->model->find($id);
    }

    /** @return Collection<int, User> */
    public function getByTenant(Tenant $tenant): Collection
    {
        return $this->model->where('tenant_id', $tenant->id)->orderBy('name')->get();
    }

    /** @return Collection<int, User> */
    public function searchInTenant(Tenant $tenant, string $term): Collection
    {
        $needle = '%'.mb_strtolower($term).'%';

        return $this->model->where('tenant_id', $tenant->id)
            ->where(function ($query) use ($needle): void {
                $query->whereRaw('LOWER(name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(username) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$needle]);
            })
            ->orderBy('name')
            ->get();
    }

    public function countEnabledInTenant(Tenant $tenant): int
    {
        return $this->model->where('tenant_id', $tenant->id)->whereNull('disabled_at')->count();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): User
    {
        return $this->model->create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(User $user, array $data): User
    {
        $user->update($data);

        return $user;
    }

    /** @return Collection<int, User> */
    public function findRecoverableByEmail(string $email): Collection
    {
        return $this->model->withoutGlobalScope(TenantScope::class)
            ->with('tenant')
            ->whereNotNull('tenant_id')
            ->whereNull('disabled_at')
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
            ->orderBy('tenant_id')
            ->orderBy('id')
            ->get();
    }

    public function emailTakenByAnother(Tenant $tenant, string $email, ?int $exceptUserId): bool
    {
        return $this->model->where('tenant_id', $tenant->id)
            ->when($exceptUserId, fn ($query) => $query->whereKeyNot($exceptUserId))
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
            ->exists();
    }

    public function markEmailVerified(User $user, ?Carbon $at): void
    {
        $user->forceFill(['email_verified_at' => $at])->save();
    }

    public function endSessions(User $user, ?string $exceptSessionId = null): void
    {
        DB::table(config('session.table'))
            ->where('user_id', $user->id)
            ->when($exceptSessionId, fn ($query) => $query->where('id', '!=', $exceptSessionId))
            ->delete();
    }

    public function expireTokens(User $user, ?int $exceptTokenId = null): void
    {
        $user->tokens()
            ->when($exceptTokenId, fn ($query) => $query->whereKeyNot($exceptTokenId))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->update(['expires_at' => now()->subSecond()]);
    }

    public function forgetRememberToken(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();
    }

    public function delete(User $user): bool
    {
        return (bool) $user->delete();
    }
}
