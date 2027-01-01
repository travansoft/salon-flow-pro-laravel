<?php

namespace App\Services;

use App\Enums\PlanFeature;
use App\Repositories\Contracts\PlanRepositoryInterface;

class PlanCatalogService
{
    public function __construct(
        private PlanRepositoryInterface $plans,
        private PlatformSettingsService $settings,
        private LaunchOfferService $launchOffer,
    ) {}

    public function trialDays(): int
    {
        return $this->launchOffer->advertisedTrialDays();
    }

    /**
     * @return array{
     *     trial_days: int,
     *     standard_trial_days: int,
     *     launch_offer: ?string,
     *     plans: array<int, array<string, mixed>>,
     *     features: array<string, string>,
     * }
     */
    public function pricingListing(): array
    {
        $listing = $this->landingListing();

        $listing['plans'] = array_map(function (array $plan): array {
            $yearly = $plan['price_yearly'];
            $plan['yearly_monthly_equivalent'] = $yearly ? (int) round($yearly / 12) : null;
            $plan['yearly_savings'] = $yearly ? max(0, (int) round(12 * $plan['price_monthly'] - $yearly)) : null;
            $plan['yearly_savings_percent'] = $yearly && $plan['price_monthly'] > 0
                ? max(0, (int) round((1 - $yearly / (12 * $plan['price_monthly'])) * 100))
                : null;

            return $plan;
        }, $listing['plans']);

        $listing['max_savings_percent'] = max([0, ...array_filter(array_column($listing['plans'], 'yearly_savings_percent'), fn ($percent): bool => $percent !== null)]);
        $listing['has_yearly'] = count(array_filter(array_column($listing['plans'], 'price_yearly'))) > 0;

        $listing['features'] = [];
        foreach (PlanFeature::cases() as $feature) {
            $listing['features'][$feature->value] = $feature->label();
        }

        return $listing;
    }

    /**
     * @return array{
     *     trial_days: int,
     *     standard_trial_days: int,
     *     launch_offer: ?string,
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
     *     standard_trial_days: int,
     *     launch_offer: ?string,
     *     plans: array<int, array<string, mixed>>,
     *     billing_period: string,
     *     selected_slug: ?string,
     *     pay_now: bool,
     * }
     */
    public function signupContext(?string $planSlug, ?string $mode, ?string $billing = null): array
    {
        $listing = $this->landingListing();
        $slugs = array_column($listing['plans'], 'slug');

        $selected = in_array($planSlug, $slugs, true) ? $planSlug : null;
        $selected ??= in_array($this->settings->trialPlanSlug(), $slugs, true) ? $this->settings->trialPlanSlug() : ($slugs[0] ?? null);

        $chosen = collect($listing['plans'])->firstWhere('slug', $selected);
        $yearly = $billing === 'yearly' && ($chosen['price_yearly'] ?? null) !== null;

        return [
            ...$listing,
            'billing_period' => $yearly ? 'yearly' : 'monthly',
            'selected_slug' => $selected,
            'pay_now' => $mode === 'pay' || $listing['trial_days'] === 0,
        ];
    }

    /**
     * @return array{
     *     trial_days: int,
     *     standard_trial_days: int,
     *     launch_offer: ?string,
     *     plans: array<int, array{
     *         slug: string,
     *         name: string,
     *         price_monthly: float,
     *         price_yearly: ?float,
     *         extra_branch_price: ?float,
     *         max_users: ?int,
     *         max_branches: ?int,
     *         features: array<int, string>,
     *         is_featured: bool,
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
            'is_featured' => (bool) $plan->is_featured,
        ])->values()->all();

        return [
            'trial_days' => $this->launchOffer->advertisedTrialDays(),
            'standard_trial_days' => $this->settings->trialDays(),
            'launch_offer' => $this->launchOffer->headline(),
            'plans' => $plans,
        ];
    }
}
