<?php

namespace App\Repositories\Contracts;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

interface TenantUserRepositoryInterface
{
    public function findById(int $id): ?User;

    /** @return Collection<int, User> */
    public function getByTenant(Tenant $tenant): Collection;

    /** @return Collection<int, User> */
    public function searchInTenant(Tenant $tenant, string $term): Collection;

    public function countEnabledInTenant(Tenant $tenant): int;

    /** @param array<string, mixed> $data */
    public function create(array $data): User;

    /** @param array<string, mixed> $data */
    public function update(User $user, array $data): User;

    public function delete(User $user): bool;

    /**
     * Crosses salons on purpose: account recovery only knows the email address.
     *
     * @return Collection<int, User>
     */
    public function findRecoverableByEmail(string $email): Collection;

    public function emailTakenByAnother(Tenant $tenant, string $email, ?int $exceptUserId): bool;

    public function markEmailVerified(User $user, ?Carbon $at): void;

    public function endSessions(User $user, ?string $exceptSessionId = null): void;

    /** Expired rather than deleted, so the record stays for audit. */
    public function expireTokens(User $user, ?int $exceptTokenId = null): void;

    public function forgetRememberToken(User $user): void;
}
