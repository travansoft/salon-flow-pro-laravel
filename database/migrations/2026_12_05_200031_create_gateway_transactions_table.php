<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gateway_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->foreignId('initiated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('subscription_payment_id')->nullable()->constrained('subscription_payments')->nullOnDelete();
            $table->string('gateway', 30)->comment('payment_gateways.code');
            $table->string('order_id', 50)->unique()->comment('Merchant order id sent to the gateway');
            $table->string('status', 15)->default('initiated')->comment('initiated|pending|success|failed');
            $table->string('period', 10)->default('monthly')->comment('monthly|yearly');
            $table->unsignedSmallInteger('months')->default(1);
            $table->decimal('amount', 10, 2)->comment('Total charged including GST');
            $table->decimal('gst_amount', 10, 2)->default(0);
            $table->decimal('refunded_amount', 10, 2)->default(0)->comment('Sum of pending and successful refunds');
            $table->string('currency', 3)->default('INR');
            $table->string('gateway_txn_id', 80)->nullable();
            $table->string('bank_txn_id', 80)->nullable();
            $table->string('payment_mode', 30)->nullable();
            $table->string('response_code', 20)->nullable();
            $table->string('response_message')->nullable();
            $table->text('gateway_token')->nullable()->comment('Short-lived checkout token');
            $table->json('raw_response')->nullable()->comment('Last response received from the gateway');
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index(['gateway', 'status']);
            $table->index('gateway_txn_id');

            $table->comment('Online subscription payment attempts and their gateway outcome');
        });
    }
};
