<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->unsignedSmallInteger('trial_days')->nullable()->comment('Trial length saved at signup; null for salons that signed up before this was recorded');
            $table->unsignedSmallInteger('launch_offer_days')->nullable()->comment('Launch offer length this salon was offered at signup; null if not offered');
        });
    }
};
