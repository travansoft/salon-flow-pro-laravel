<?php

namespace App\Services\SuperAdmin;

use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Contracts\AccountRecoveryTokenRepositoryInterface;
use App\Repositories\Contracts\TenantUserRepositoryInterface;
use App\Services\AccessRevocationService;
use App\Services\RoleService;
use App\Services\TenantLimits;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class TenantUserService
{
    public function __construct(
        private TenantUserRepositoryInterface $tenantUserRepository,
        private RoleService $roleService,
        private TenantLimits $tenantLimits,
        private AccessRevocationService $access,
        private AccountRecoveryTokenRepositoryInterface $recoveryTokens,
    ) {}

    /** @param array<string, mixed> $data */
    public function create(Tenant $tenant, array $data): User
    {
        $this->tenantLimits->assertCanAddUser($tenant);

        return DB::transaction(function () use ($tenant, $data): User {
            $user = $this->tenantUserRepository->create([
                'tenant_id' => $tenant->id,
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
                'password' => Hash::make($data['password']),
            ]);

            $user->syncRoles($this->roleService->resolveForTenant($data['roles'] ?? [], $tenant->id));
            $user->branches()->sync($data['branch_ids'] ?? []);

            return $user;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $profileData = [
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'] ?? null,
            ];

            $emailChanged = $profileData['email'] !== $user->email;

            if (! empty($data['password'])) {
                $profileData['password'] = Hash::make($data['password']);
            }

            $this->tenantUserRepository->update($user, $profileData);

            if ($emailChanged) {
                $this->tenantUserRepository->markEmailVerified($user, null);
                $this->recoveryTokens->cancelOpenForUser($user->id);
            }

            if (array_key_exists('roles', $data)) {
                $user->syncRoles($this->roleService->resolveForTenant($data['roles'], $user->tenant_id));
            }

            if (array_key_exists('branch_ids', $data)) {
                $user->branches()->sync($data['branch_ids']);
            }

            if (! empty($data['password'])) {
                $this->revokeAfterPasswordSet($user);
            }

            return $user->refresh();
        });
    }

    public function disableLogin(User $user): User
    {
        $this->tenantUserRepository->update($user, ['disabled_at' => now()]);

        $this->access->signOutEverywhere($user);

        return $user->refresh();
    }

    /** An administrator changing their own password stays signed in where they are. */
    private function revokeAfterPasswordSet(User $user): void
    {
        $isSelf = Auth::user()?->is($user) ?? false;
        $currentToken = $isSelf ? Auth::user()->currentAccessToken() : null;

        $this->access->passwordChanged(
            $user,
            $user->tenant,
            $isSelf && session()->isStarted() ? session()->getId() : null,
            $currentToken instanceof PersonalAccessToken ? $currentToken->id : null,
        );
    }

    public function enableLogin(User $user): User
    {
        $this->tenantLimits->assertCanAddUser($user->tenant);

        $this->tenantUserRepository->update($user, ['disabled_at' => null]);

        return $user->refresh();
    }
}
