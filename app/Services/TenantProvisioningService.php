<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Http\Middleware\CaptureSignupSource;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Contracts\BranchRepositoryInterface;
use App\Repositories\Contracts\PlanRepositoryInterface;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Repositories\Contracts\TenantUserRepositoryInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class TenantProvisioningService
{
    private const ReservedSlugs = ['login', 'register', 'admin', 'api'];

    private const MaxSlugLength = 30;

    private const MinSlugLength = 3;

    private const NewSalonGstRate = 5;

    public function __construct(
        private TenantRepositoryInterface $tenants,
        private BranchRepositoryInterface $branches,
        private TenantUserRepositoryInterface $users,
        private PlanRepositoryInterface $plans,
        private PlatformSettingsService $settings,
        private RoleService $roleService,
        private PlanPricing $pricing,
    ) {}

    /**
     * Creates the tenant, its Main Branch and the Owner user atomically. The
     * tenant stays inactive and pending verification until the owner confirms
     * their email.
     *
     * @param  array{salon_name: string, owner_name: string, email: string, phone?: ?string, username: string, password: string, plan_slug?: ?string, pay_now?: bool, salon_id?: ?string, billing_period?: ?string, source?: array<string, string>}  $data
     * @return array{tenant: Tenant, owner: User}
     */
    public function provision(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $identifier = filled($data['salon_id'] ?? null) ? $data['salon_id'] : $this->uniqueIdentifier($data['salon_name']);

            $plan = $this->plans->findBySlug($data['plan_slug'] ?? $this->settings->trialPlanSlug());

            $tenant = $this->tenants->create([
                ...Arr::only($data['source'] ?? [], CaptureSignupSource::Keys),
                'name' => $data['salon_name'],
                'slug' => $identifier,
                'subdomain' => $identifier,
                'phone' => $data['phone'] ?? null,
                'owner_email' => $data['email'],
                'default_gst_rate' => self::NewSalonGstRate,
                'short_invoice_number' => true,
                'is_active' => false,
                'subscription_status' => SubscriptionStatus::PendingVerification,
                'plan_id' => $plan?->id,
                'signup_mode' => ($data['pay_now'] ?? false) ? 'pay_now' : 'trial',
                'billing_period' => $this->pricing->normalizePeriod($data['billing_period'] ?? null, $plan),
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
        $base = substr(preg_replace('/[^a-z0-9]/', '', strtolower(Str::ascii($salonName))), 0, self::MaxSlugLength);

        if (strlen($base) < self::MinSlugLength) {
            do {
                $candidate = 'salon'.random_int(100, 99999);
            } while ($this->isUnavailable($candidate));

            return $candidate;
        }

        $candidate = $base;
        $suffix = 2;

        while ($this->isUnavailable($candidate)) {
            $candidate = substr($base, 0, self::MaxSlugLength - strlen((string) $suffix)).$suffix;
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
