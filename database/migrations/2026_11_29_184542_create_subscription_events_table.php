<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40)->comment('verified|trial_extended|extended_free|payment|plan_changed|locked|unlocked');
            $table->smallInteger('days')->nullable();
            $table->timestamp('old_ends_at')->nullable();
            $table->timestamp('new_ends_at')->nullable();
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('platform_admin_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
        });
    }
};
