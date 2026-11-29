<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Contracts\BranchRepositoryInterface;
use App\Repositories\Contracts\PlanRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Repositories\Contracts\TenantUserRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class TenantProvisioningService
{
    private const ReservedSlugs = ['login', 'register', 'admin', 'api'];

    private const MaxSlugLength = 40;

    public function __construct(
        private TenantRepositoryInterface $tenants,
        private BranchRepositoryInterface $branches,
        private TenantUserRepositoryInterface $users,
        private PlanRepositoryInterface $plans,
        private PlatformSettingsService $settings,
        private RoleService $roleService,
    ) {}

    /**
     * Creates the tenant, its Main Branch and the Owner user atomically. The
     * tenant stays inactive and pending verification until the owner confirms
     * their email.
     *
     * @param  array{salon_name: string, owner_name: string, email: string, phone?: ?string, username: string, password: string}  $data
     * @return array{tenant: Tenant, owner: User}
     */
    public function provision(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $identifier = $this->uniqueIdentifier($data['salon_name']);

            $tenant = $this->tenants->create([
                'name' => $data['salon_name'],
                'slug' => $identifier,
                'subdomain' => $identifier,
                'phone' => $data['phone'] ?? null,
                'owner_email' => $data['email'],
                'is_active' => false,
                'subscription_status' => SubscriptionStatus::PendingVerification,
                'plan_id' => $this->plans->findBySlug($this->settings->trialPlanSlug())?->id,
            ]);

            $branch = $this->branches->create([
                'tenant_id' => $tenant->id,
                'name' => 'Main Branch',
                'slug' => 'main',
                'invoice_prefix' => 'INV',
                'is_active' => true,
            ]);

            $owner = $this->users->create([
                'tenant_id' => $tenant->id,
                'name' => $data['owner_name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $roles = $this->roleService->resolveForTenant(['Owner'], $tenant->id);

            if ($roles->isEmpty()) {
                throw new RuntimeException('The Owner role is missing; run the permission seeder.');
            }

            $owner->syncRoles($roles);
            $owner->branches()->sync([$branch->id]);

            return ['tenant' => $tenant, 'owner' => $owner];
        });
    }

    public function uniqueIdentifier(string $salonName): string
    {
        $base = Str::limit(Str::slug($salonName), self::MaxSlugLength, '');
        $base = trim($base, '-') ?: 'salon';

        $candidate = $base;
        $suffix = 2;

        while ($this->isUnavailable($candidate)) {
            $candidate = "{$base}-{$suffix}";
            $suffix++;
        }

        return $candidate;
    }

    private function isUnavailable(string $candidate): bool
    {
        if (in_array($candidate, self::ReservedSlugs, true)) {
            return true;
        }

        if (in_array($candidate, config('tenancy.reserved_subdomains'), true)) {
            return true;
        }

        return $this->tenants->identifierTaken($candidate);
    }
}
