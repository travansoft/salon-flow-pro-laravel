<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incentive_settings', function (Blueprint $table): void {
            $table->decimal('product_incentive_percent', 5, 2)->default(4)->after('referring_share_percent')
                ->comment('Flat incentive percent on billed product value, credited from the first sale');
        });
    }
};
