<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_email_changes', function (Blueprint $table): void {
            $table->comment('Owner email changes made by platform support, with the checks done');
            $table->id();
            $table->foreignId('platform_admin_id')->nullable()->constrained()->nullOnDelete();
            $table->string('platform_admin_name')->comment('Snapshot of who made the change');
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('old_email')->nullable();
            $table->string('new_email');
            $table->string('checked_phone')->nullable()->comment('Salon phone on record that support called');
            $table->string('second_check_type', 30)->comment('payment_reference|gstin');
            $table->string('second_check_value', 100);
            $table->text('note');
            $table->timestamps();

            $table->index(['tenant_id', 'user_id']);
        });
    }
};
