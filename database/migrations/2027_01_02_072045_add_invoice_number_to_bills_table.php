<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bills', function (Blueprint $table) {
            $table->string('invoice_number', 32)->nullable()->comment('Number as issued; never changes');
            $table->index(['tenant_id', 'invoice_number']);
        });

        // Fills only the new column, with the number each issued bill already shows.
        $prefixes = DB::table('branches')->pluck('invoice_prefix', 'id');

        DB::table('bills')
            ->whereNotNull('financial_year')
            ->select(['id', 'branch_id', 'financial_year', 'bill_number'])
            ->chunkById(500, function ($bills) use ($prefixes): void {
                foreach ($bills as $bill) {
                    $prefix = $prefixes[$bill->branch_id] ?? 'INV';

                    DB::table('bills')->where('id', $bill->id)->update([
                        'invoice_number' => "{$prefix}/{$bill->financial_year}/".str_pad((string) $bill->bill_number, 5, '0', STR_PAD_LEFT),
                    ]);
                }
            });
    }
};
