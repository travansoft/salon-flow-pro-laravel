<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\PlatformSetting;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'slug' => 'starter',
                'name' => 'Starter',
                'price_monthly' => 499,
                'price_yearly' => 4990,
                'extra_branch_price' => null,
                'max_users' => 3,
                'max_branches' => 1,
                'features' => ['billing', 'appointments', 'clients', 'expenses'],
                'sort_order' => 1,
            ],
            [
                'slug' => 'growth',
                'name' => 'Growth',
                'price_monthly' => 999,
                'price_yearly' => 9990,
                'extra_branch_price' => null,
                'max_users' => 10,
                'max_branches' => 1,
                'features' => ['billing', 'appointments', 'clients', 'expenses', 'inventory', 'incentives', 'reports', 'bridal'],
                'sort_order' => 2,
            ],
            [
                'slug' => 'pro',
                'name' => 'Pro',
                'price_monthly' => 1999,
                'price_yearly' => 19990,
                'extra_branch_price' => 499,
                'max_users' => 25,
                'max_branches' => 3,
                'features' => ['billing', 'appointments', 'clients', 'expenses', 'inventory', 'incentives', 'reports', 'bridal', 'consolidated_reports'],
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::firstOrCreate(['slug' => $plan['slug']], $plan);
        }

        if (! Plan::query()->where('is_featured', true)->exists()) {
            Plan::query()->where('slug', 'growth')->update(['is_featured' => true]);
        }

        PlatformSetting::firstOrCreate(['key' => 'trial_days'], ['value' => '14']);
        PlatformSetting::firstOrCreate(['key' => 'trial_plan_slug'], ['value' => 'growth']);
    }
}
