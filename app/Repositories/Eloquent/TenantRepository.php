<?php

namespace App\Repositories\Eloquent;

use App\Enums\SubscriptionStatus;
use App\Models\Tenant;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class TenantRepository implements TenantRepositoryInterface
{
    public const DirectSource = '(direct)';

    public function __construct(private Tenant $model) {}

    public function findById(int $id): ?Tenant
    {
        return $this->model->find($id);
    }

    public function findByIdForUpdate(int $id): ?Tenant
    {
        return $this->model->newQuery()->lockForUpdate()->find($id);
    }

    /** @param array<int, int> $excludedIds */
    public function countLaunchOfferSalons(array $excludedIds): int
    {
        return $this->model->whereNotNull('launch_offer_at')->whereNotIn('id', $excludedIds)->count();
    }

    /** @return Collection<int, Tenant> */
    public function getUnpaidTrialSalons(?string $search): Collection
    {
        return $this->model
            ->whereNotNull('trial_ends_at')
            ->whereIn('subscription_status', [SubscriptionStatus::Trialing, SubscriptionStatus::Locked])
            ->whereDoesntHave('subscriptionPayments')
            ->when($search, fn (Builder $query) => $query->search($search))
            ->orderBy('trial_ends_at')
            ->get();
    }

    public function findActiveByCustomDomain(string $domain): ?Tenant
    {
        return $this->model->active()->where('custom_domain', $domain)->first();
    }

    public function findActiveBySubdomain(string $subdomain): ?Tenant
    {
        return $this->model->active()->where('subdomain', $subdomain)->first();
    }

    public function findActiveBySlug(string $slug): ?Tenant
    {
        return $this->model->active()->where('slug', $slug)->first();
    }

    public function identifierTaken(string $identifier): bool
    {
        return $this->model
            ->where('slug', $identifier)
            ->orWhere('subdomain', $identifier)
            ->exists();
    }

    public function ownerEmailTaken(string $email, int $exceptTenantId): bool
    {
        return $this->model
            ->whereKeyNot($exceptTenantId)
            ->whereRaw('LOWER(owner_email) = ?', [mb_strtolower($email)])
            ->exists();
    }

    public function findPendingByOwnerEmail(string $email): ?Tenant
    {
        return $this->model
            ->where('subscription_status', SubscriptionStatus::PendingVerification)
            ->where('owner_email', $email)
            ->latest('id')
            ->first();
    }

    /** @return Collection<int, Tenant> */
    public function getAllActive(): Collection
    {
        return $this->model->active()->get();
    }

    /** @return Collection<int, Tenant> */
    public function getAll(): Collection
    {
        return $this->model->orderBy('name')->get();
    }

    /** @return Collection<int, Tenant> */
    public function search(string $term): Collection
    {
        return $this->model->search($term)->orderBy('name')->get();
    }

    /** @return Collection<int, Tenant> */
    /** @param array{plan?: ?int, signup_mode?: ?string, from?: ?string, to?: ?string, paid?: ?bool} $extra */
    public function getFiltered(?string $search, ?string $subscriptionFilter, array $extra = []): Collection
    {
        $now = now();
        $soon = $now->copy()->addDays(7);

        return $this->model
            ->with('plan')
            ->when($search, fn (Builder $query) => $query->search($search))
            ->when($subscriptionFilter === 'expiring', fn (Builder $query) => $query->where(function (Builder $query) use ($now, $soon): void {
                $query->where(fn (Builder $q) => $q->where('subscription_status', 'trialing')->whereBetween('trial_ends_at', [$now, $soon]))
                    ->orWhere(fn (Builder $q) => $q->whereIn('subscription_status', ['active', 'past_due'])->whereBetween('subscription_ends_at', [$now, $soon]));
            }))
            ->when($subscriptionFilter !== null && $subscriptionFilter !== 'expiring', fn (Builder $query) => $query->where('subscription_status', $subscriptionFilter))
            ->when($extra['plan'] ?? null, fn (Builder $query, int $planId) => $query->where('plan_id', $planId))
            ->when($extra['signup_mode'] ?? null, fn (Builder $query, string $mode) => $query->where('signup_mode', $mode))
            ->when($extra['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('created_at', '>=', $from))
            ->when($extra['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('created_at', '<=', $to))
            ->when($extra['source'] ?? null, fn (Builder $query, string $source) => $source === self::DirectSource
                ? $query->whereNull('utm_source')
                : $query->where('utm_source', $source))
            ->when($extra['paid'] ?? null, fn (Builder $query) => $query->whereHas('subscriptionPayments'))
            ->orderBy('name')
            ->get();
    }

    /** @return array<int, string> */
    public function signupSources(): array
    {
        return $this->model->whereNotNull('utm_source')->distinct()->orderBy('utm_source')->pluck('utm_source')->all();
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Tenant
    {
        return $this->model->create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(Tenant $tenant, array $data): Tenant
    {
        $tenant->update($data);

        return $tenant;
    }
}
