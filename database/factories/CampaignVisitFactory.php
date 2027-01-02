<?php

namespace Database\Factories;

use App\Models\CampaignVisit;
use App\Services\Marketing\MarketingSettings;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CampaignVisit>
 */
class CampaignVisitFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'visit_date' => now(MarketingSettings::Timezone)->toDateString(),
            'utm_source' => 'facebook-group',
            'utm_medium' => 'social',
            'utm_campaign' => 'launch',
            'utm_content' => fake()->unique()->slug(2),
            'visits' => fake()->numberBetween(1, 50),
        ];
    }
}
