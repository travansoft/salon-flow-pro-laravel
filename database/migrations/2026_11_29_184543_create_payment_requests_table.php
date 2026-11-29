<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('mode', 10)->comment('upi|neft|imps|rtgs');
            $table->string('utr', 60)->comment('Bank or UPI reference number');
            $table->date('paid_on');
            $table->unsignedSmallInteger('months')->default(1)->comment('Months of validity being paid for');
            $table->string('receipt_path')->nullable()->comment('Path on the private disk');
            $table->string('status', 15)->default('pending')->comment('pending|approved|rejected');
            $table->text('reject_reason')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable()->comment('platform_admins.id');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['status', 'created_at']);
        });
    }
};
