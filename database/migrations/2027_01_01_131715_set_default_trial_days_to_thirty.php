<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Only the setting for future signups changes; stored trial end dates are not touched. */
    public function up(): void
    {
        DB::table('platform_settings')->where('key', 'trial_days')->update(['value' => '30', 'updated_at' => now()]);
    }
};
