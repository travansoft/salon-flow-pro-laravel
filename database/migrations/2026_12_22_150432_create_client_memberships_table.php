<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_memberships', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_plan_id')->constrained('membership_plans')->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->decimal('fee_paid', 10, 2)->default(0);
            $table->foreignId('bill_id')->nullable()->constrained()->nullOnDelete()->comment('Bill that collected the membership fee');
            $table->timestamps();

            $table->index(['tenant_id', 'client_id', 'ends_on']);
            $table->index(['tenant_id', 'ends_on']);

            $table->comment('Memberships assigned to clients');
        });
    }
};
