<?php

namespace App\Services\SuperAdmin;

use App\Enums\PlanFeature;
use App\Models\Plan;
use App\Repositories\Contracts\PlanRepositoryInterface;
use App\Services\PlatformSettingsService;
use DomainException;
use Illuminate\Support\Facades\DB;

class PlanService
{
    private const TrackedFields = [
        'price_monthly',
        'price_yearly',
        'extra_branch_price',
        'max_users',
        'max_branches',
    ];

    public function __construct(
        private PlanRepositoryInterface $plans,
        private PlatformSettingsService $settings,
        private SuperAdminActivityLogger $activityLogger,
    ) {}

    /** @param array<string, mixed> $data */
    public function create(array $data): Plan
    {
        $plan = DB::transaction(function () use ($data): Plan {
            $plan = $this->plans->create($this->normalize($data));

            $this->enforceSingleFeatured($plan);

            return $plan;
        });

        $this->activityLogger->log('plan.created', "Created plan \"{$plan->name}\"", $plan);

        return $plan;
    }

    /** @param array<string, mixed> $data */
    public function update(Plan $plan, array $data): Plan
    {
        $before = $plan->only(self::TrackedFields);

        $wasFeatured = $plan->is_featured;

        $updated = DB::transaction(function () use ($plan, $data): Plan {
            $updated = $this->plans->update($plan, $this->normalize($data));

            $this->enforceSingleFeatured($updated);

            return $updated;
        });

        $changes = $this->describeChanges($before, $updated->only(self::TrackedFields));

        if ($wasFeatured !== $updated->is_featured) {
            $featuredChange = $updated->is_featured ? 'marked as most popular' : 'no longer most popular';
            $changes = $changes === '' ? $featuredChange : "{$changes}, {$featuredChange}";
        }

        $suffix = $changes === '' ? '' : ": {$changes}";

        $this->activityLogger->log('plan.updated', "Updated plan \"{$updated->name}\"{$suffix}", $updated);

        return $updated;
    }

    public function toggleActive(Plan $plan): Plan
    {
        $updated = $this->plans->update($plan, ['is_active' => ! $plan->is_active]);

        $state = $updated->is_active ? 'Enabled' : 'Disabled';
        $this->activityLogger->log($updated->is_active ? 'plan.enabled' : 'plan.disabled', "{$state} plan \"{$updated->name}\"", $updated);

        return $updated;
    }

    public function delete(Plan $plan): void
    {
        if ($this->plans->tenantCount($plan) > 0) {
            throw new DomainException('This plan is assigned to tenants and cannot be deleted. Disable it instead.');
        }

        if ($plan->slug === $this->settings->trialPlanSlug()) {
            throw new DomainException('This plan is the default for new trials. Pick another trial plan first.');
        }

        $name = $plan->name;
        $this->plans->delete($plan);

        $this->activityLogger->log('plan.deleted', "Deleted plan \"{$name}\"");
    }

    private function enforceSingleFeatured(Plan $plan): void
    {
        if ($plan->is_featured) {
            $this->plans->clearFeaturedExcept($plan);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        if (array_key_exists('features', $data)) {
            $data['features'] = array_values(array_intersect(PlanFeature::values(), $data['features'] ?? []));
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private function describeChanges(array $before, array $after): string
    {
        $changes = [];

        foreach (self::TrackedFields as $field) {
            if ($this->format($before[$field]) === $this->format($after[$field])) {
                continue;
            }

            $changes[] = "{$field} {$this->format($before[$field])} -> {$this->format($after[$field])}";
        }

        return implode(', ', $changes);
    }

    private function format(mixed $value): string
    {
        if ($value === null || $value === '') {
            return 'none';
        }

        return is_numeric($value) ? (string) (float) $value : (string) $value;
    }
}
