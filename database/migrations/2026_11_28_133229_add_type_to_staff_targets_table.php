<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_targets', function (Blueprint $table): void {
            $table->string('type', 20)->default('service')->after('staff_profile_id')->comment('service|product; each type has its own monthly target');

            $table->dropUnique(['tenant_id', 'staff_profile_id', 'month']);
            $table->unique(['tenant_id', 'staff_profile_id', 'month', 'type']);
            $table->index(['tenant_id', 'month', 'type']);
        });
    }
};
