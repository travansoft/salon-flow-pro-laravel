<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('clients')
            ->select('tenant_id', 'phone')
            ->whereNull('deleted_at')
            ->where('phone', '<>', '')
            ->groupBy('tenant_id', 'phone')
            ->havingRaw('count(*) > 1')
            ->get()
            ->count();

        if ($duplicates > 0) {
            throw new RuntimeException(
                "{$duplicates} duplicate client phone number group(s) remain. Run `php artisan clients:find-duplicate-phones`, ".
                'then `php artisan clients:merge-duplicates`, and resolve the rest manually before migrating.'
            );
        }

        DB::statement('CREATE UNIQUE INDEX clients_tenant_id_phone_unique ON clients (tenant_id, phone) WHERE deleted_at IS NULL AND phone <> \'\'');
    }
};
