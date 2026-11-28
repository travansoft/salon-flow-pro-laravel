<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table): void {
            $table->string('type', 20)->default('service')->after('name')->comment('service|product; products are retail items billed like services with their own staff target');

            $table->index(['tenant_id', 'type']);
        });
    }
};
