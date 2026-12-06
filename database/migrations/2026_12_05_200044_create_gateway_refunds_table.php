<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gateway_refunds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('gateway_transaction_id')->constrained('gateway_transactions')->cascadeOnDelete();
            $table->string('ref_id', 50)->unique()->comment('Merchant refund reference sent to the gateway');
            $table->string('gateway_refund_id', 80)->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('status', 15)->default('pending')->comment('pending|success|failed');
            $table->string('reason')->nullable();
            $table->string('response_message')->nullable();
            $table->unsignedBigInteger('initiated_by')->nullable()->comment('platform_admins.id');
            $table->json('raw_response')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
            $table->index(['gateway_transaction_id', 'status']);

            $table->comment('Refunds raised against online gateway transactions');
        });
    }
};
