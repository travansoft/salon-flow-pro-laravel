<?php

namespace Database\Seeders;

use App\Models\CampaignVisit;
use Illuminate\Database\Seeder;

/** Sample data for local work only; not part of DatabaseSeeder. */
class CampaignVisitSeeder extends Seeder
{
    public function run(): void
    {
        CampaignVisit::factory()->count(5)->create();
    }
}
