<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('clients')
            ->where('phone', '<>', '')
            ->orderBy('id')
            ->each(function (object $client): void {
                $digits = preg_replace('/\D+/', '', (string) $client->phone) ?? '';
                $normalized = strlen($digits) > 10 ? substr($digits, -10) : $digits;

                if ($normalized !== $client->phone) {
                    DB::table('clients')->where('id', $client->id)->update(['phone' => $normalized]);
                }
            });
    }
};
