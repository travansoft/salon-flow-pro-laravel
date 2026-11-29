<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->foreignId('plan_id')->nullable()->after('is_active')->constrained('plans')->nullOnDelete();
            $table->decimal('custom_price', 10, 2)->nullable()->comment('Negotiated monthly price overriding the plan price');
            $table->string('subscription_status', 30)->default('active')->comment('pending_verification|trialing|active|past_due|locked|canceled');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('subscription_ends_at')->nullable()->comment('Paid or granted validity end; null means no expiry');
            $table->string('owner_email')->nullable();

            $table->index('subscription_status');
            $table->index('subscription_ends_at');
            $table->index('trial_ends_at');
        });
    }
};
