<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_gateways', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 30)->unique()->comment('Driver code, e.g. paytm');
            $table->string('name', 80);
            $table->boolean('is_enabled')->default(false)->comment('Offered to tenants at checkout');
            $table->string('mode', 10)->default('test')->comment('test|live');
            $table->text('credentials')->nullable()->comment('Encrypted JSON of merchant credentials');
            $table->timestamps();

            $table->comment('Platform-wide online payment gateways, each switched on or off separately');
        });
    }
};
