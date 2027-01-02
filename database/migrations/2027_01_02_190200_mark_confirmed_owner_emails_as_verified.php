<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Owners who registered on the website already confirmed their email to activate
     * the salon, but that was only recorded on the salon, never on the user.
     */
    public function up(): void
    {
        $tenants = DB::table('tenants')
            ->whereNotNull('signup_mode')
            ->whereNotNull('owner_email')
            ->where('subscription_status', '!=', 'pending_verification')
            ->get(['id', 'owner_email']);

        foreach ($tenants as $tenant) {
            DB::table('users')
                ->where('tenant_id', $tenant->id)
                ->whereNull('email_verified_at')
                ->whereRaw('LOWER(email) = ?', [mb_strtolower($tenant->owner_email)])
                ->update(['email_verified_at' => now()]);
        }
    }
};
