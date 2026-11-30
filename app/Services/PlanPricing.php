<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Tenant;

class PlanPricing
{
    public const Monthly = 'monthly';

    public const Yearly = 'yearly';

    public const YearMonths = 12;

    /**
     * @return array{amount: float, months: int, period: string, saving: float, monthly_equivalent: float}
     */
    public function amountFor(Plan $plan, string $period, ?Tenant $tenant = null): array
    {
        return $this->amountForMonths($plan, $period === self::Yearly ? self::YearMonths : 1, $tenant);
    }

    /**
     * @return array{amount: float, months: int, period: string, saving: float, monthly_equivalent: float}
     */
    public function amountForMonths(Plan $plan, int $months, ?Tenant $tenant = null): array
    {
        $monthly = (float) $plan->price_monthly;
        $standard = round($monthly * $months, 2);
        $amount = $standard;

        if ($tenant?->custom_price !== null) {
            $amount = round((float) $tenant->custom_price * $months, 2);
            $standard = $amount;
        }

        if ($tenant?->custom_price === null && $months === self::YearMonths && $plan->price_yearly !== null) {
            $amount = round((float) $plan->price_yearly, 2);
        }

        return [
            'amount' => $amount,
            'months' => $months,
            'period' => $months === self::YearMonths ? self::Yearly : self::Monthly,
            'saving' => max(0.0, round($standard - $amount, 2)),
            'monthly_equivalent' => round($amount / $months, 2),
        ];
    }

    public function supportsYearly(Plan $plan): bool
    {
        return $plan->price_yearly !== null;
    }

    public function normalizePeriod(?string $period, ?Plan $plan): string
    {
        if ($period === self::Yearly && $plan !== null && $this->supportsYearly($plan)) {
            return self::Yearly;
        }

        return self::Monthly;
    }
}
