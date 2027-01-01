<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite rebuilds a table to alter it and loses the WHERE clause of partial indexes; PostgreSQL keeps it.
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            return;
        }

        DB::statement('drop index if exists services_tenant_id_branch_id_code_unique');
        DB::statement('create unique index services_tenant_id_branch_id_code_unique on services (tenant_id, branch_id, code) where deleted_at is null');

        DB::statement('drop index if exists products_tenant_id_branch_id_sku_unique');
        DB::statement('create unique index products_tenant_id_branch_id_sku_unique on products (tenant_id, branch_id, sku) where deleted_at is null and sku is not null');
    }
};
