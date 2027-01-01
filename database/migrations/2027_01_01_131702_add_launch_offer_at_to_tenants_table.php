<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->timestamp('launch_offer_at')->nullable()->comment('When the salon took a launch offer place; null for everyone else');
            $table->index('launch_offer_at');
        });
    }
};
