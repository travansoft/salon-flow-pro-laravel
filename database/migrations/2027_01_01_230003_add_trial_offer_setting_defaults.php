<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Adds only the settings that are missing; values already saved are kept. */
    public function up(): void
    {
        $defaults = [
            'trial_days' => '30',
            'launch_offer_enabled' => '1',
            'launch_offer_days' => '90',
            'launch_offer_limit' => '10',
        ];

        foreach ($defaults as $key => $value) {
            DB::table('platform_settings')->insertOrIgnore([
                'key' => $key,
                'value' => $value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
