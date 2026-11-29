<?php

namespace App\Services;

use App\Enums\PlanFeature;
use App\Repositories\Contracts\PlanRepositoryInterface;

class PlanCatalogService
{
    public function __construct(
        private PlanRepositoryInterface $plans,
        private PlatformSettingsService $settings,
    ) {}

    /**
     * @return array{
     *     trial_days: int,
     *     plans: array<int, array<string, mixed>>,
     * }
     */
    public function landingListing(): array
    {
        $listing = $this->publicListing();

        $listing['plans'] = array_map(function (array $plan): array {
            $plan['feature_labels'] = array_map(
                fn (string $feature): string => PlanFeature::tryFrom($feature)?->label() ?? ucfirst(str_replace('_', ' ', $feature)),
                $plan['features'],
            );

            return $plan;
        }, $listing['plans']);

        return $listing;
    }

    /**
     * @return array{
     *     trial_days: int,
     *     plans: array<int, array{
     *         slug: string,
     *         name: string,
     *         price_monthly: float,
     *         price_yearly: ?float,
     *         extra_branch_price: ?float,
     *         max_users: ?int,
     *         max_branches: ?int,
     *         features: array<int, string>,
     *     }>,
     * }
     */
    public function publicListing(): array
    {
        $plans = $this->plans->getActive()->map(fn ($plan): array => [
            'slug' => $plan->slug,
            'name' => $plan->name,
            'price_monthly' => (float) $plan->price_monthly,
            'price_yearly' => $plan->price_yearly === null ? null : (float) $plan->price_yearly,
            'extra_branch_price' => $plan->extra_branch_price === null ? null : (float) $plan->extra_branch_price,
            'max_users' => $plan->max_users,
            'max_branches' => $plan->max_branches,
            'features' => $plan->features ?? [],
        ])->values()->all();

        return [
            'trial_days' => $this->settings->trialDays(),
            'plans' => $plans,
        ];
    }
}
