<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_profiles', function (Blueprint $table): void {
            $table->boolean('is_owner')->default(false)->after('is_active')
                ->comment('Owner credit profile: hidden from normal staff pickers and excluded from incentives and targets');

            $table->index(['tenant_id', 'is_owner']);
        });
    }
};
