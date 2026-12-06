<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('price_monthly', 10, 2)->default(0)->comment('Monthly price in INR, excluding GST');
            $table->decimal('price_yearly', 10, 2)->nullable()->comment('Annual price in INR, excluding GST');
            $table->decimal('extra_branch_price', 10, 2)->nullable()->comment('Monthly price of each branch above the plan limit');
            $table->unsignedSmallInteger('max_users');
            $table->unsignedSmallInteger('max_branches');
            $table->json('features')->nullable()->comment('Feature keys enabled on this plan');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }
};
