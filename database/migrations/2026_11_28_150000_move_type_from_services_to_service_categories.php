<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_categories', function (Blueprint $table): void {
            $table->string('type', 20)->default('service')->after('name')->comment('service|product; every item in the category inherits it and counts towards that target');

            $table->index(['tenant_id', 'type']);
        });

        DB::table('service_categories')
            ->whereIn('id', DB::table('services')->where('type', 'product')->whereNotNull('category_id')->select('category_id'))
            ->update(['type' => 'product']);

        Schema::table('services', function (Blueprint $table): void {
            $table->dropIndex(['tenant_id', 'type']);
            $table->dropColumn('type');
        });
    }
};
