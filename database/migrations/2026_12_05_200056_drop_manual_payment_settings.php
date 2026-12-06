<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('platform_settings')
            ->whereIn('key', [
                'payment_upi_id',
                'payment_upi_qr_path',
                'payment_upi_enabled',
                'payment_bank_enabled',
                'payment_bank_holder',
                'payment_bank_account_number',
                'payment_bank_ifsc',
                'payment_bank_name',
                'payment_bank_branch',
                'payment_bank_account_type',
                'payment_note',
            ])
            ->delete();
    }
};
