<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table): void {
            $table->boolean('restrict_staff')->default(false)->after('is_combo')
                ->comment('When true only staff linked in staff_service may be billed for this item; otherwise any staff may');
        });
    }
};
