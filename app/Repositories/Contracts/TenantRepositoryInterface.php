<?php

namespace App\Repositories\Contracts;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Collection;

interface TenantRepositoryInterface
{
    public function findById(int $id): ?Tenant;

    public function findByIdForUpdate(int $id): ?Tenant;

    /** @param array<int, int> $excludedIds */
    public function countLaunchOfferSalons(array $excludedIds): int;

    /**
     * Salons with a trial date, not yet paid, that are trialing or locked.
     *
     * @return Collection<int, Tenant>
     */
    public function getUnpaidTrialSalons(?string $search): Collection;

    public function findActiveByCustomDomain(string $domain): ?Tenant;

    public function findActiveBySubdomain(string $subdomain): ?Tenant;

    public function findActiveBySlug(string $slug): ?Tenant;

    public function identifierTaken(string $identifier): bool;

    public function findPendingByOwnerEmail(string $email): ?Tenant;

    /** @return Collection<int, Tenant> */
    public function getAllActive(): Collection;

    /** @return Collection<int, Tenant> */
    public function getAll(): Collection;

    /** @return Collection<int, Tenant> */
    public function search(string $term): Collection;

    /**
     * @param  array{plan?: ?int, signup_mode?: ?string, from?: ?string, to?: ?string, paid?: ?bool}  $extra
     * @return Collection<int, Tenant>
     */
    public function getFiltered(?string $search, ?string $subscriptionFilter, array $extra = []): Collection;

    /** @return array<int, string> */
    public function signupSources(): array;

    /** @param array<string, mixed> $data */
    public function create(array $data): Tenant;

    /** @param array<string, mixed> $data */
    public function update(Tenant $tenant, array $data): Tenant;

    public function ownerEmailTaken(string $email, int $exceptTenantId): bool;
}
