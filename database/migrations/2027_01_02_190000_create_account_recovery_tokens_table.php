<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_recovery_tokens', function (Blueprint $table): void {
            $table->comment('Single-use "set a new password" links; kept after use for audit');
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique()->comment('SHA-256 of the token; the token itself is never stored');
            $table->string('password_fingerprint', 64)->comment('SHA-256 of the password hash at issue, so any password change voids the link');
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('requested_ip', 45)->nullable();
            $table->timestamps();

            $table->index(['tenant_id']);
            $table->index(['user_id', 'used_at', 'cancelled_at']);
        });
    }
};
