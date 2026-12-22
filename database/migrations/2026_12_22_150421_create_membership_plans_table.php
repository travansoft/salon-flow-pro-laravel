<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('fee', 10, 2)->default(0)->comment('One-time membership fee billed when assigned');
            $table->unsignedSmallInteger('duration_years')->default(1);
            $table->decimal('discount_percent', 5, 2)->default(0)->comment('Discount given to members on billing');
            $table->boolean('applies_to_products')->default(false)->comment('Whether the discount also applies to product lines');
            $table->boolean('stackable')->default(false)->comment('Whether the discount stacks with a manual bill discount');
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'active']);

            $table->comment('Membership plans a salon sells to clients');
        });
    }
};
