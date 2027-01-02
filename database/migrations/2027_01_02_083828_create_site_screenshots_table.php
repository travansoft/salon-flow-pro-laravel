<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_screenshots', function (Blueprint $table): void {
            $table->comment('Screenshots uploaded to replace the built-in ones on the public site');
            $table->id();
            $table->string('slot', 40)->comment('Which screenshot this replaces');
            $table->unsignedInteger('width')->comment('Width of the uploaded PNG');
            $table->unsignedInteger('height')->comment('Height of the uploaded PNG');
            $table->longText('png')->comment('Uploaded PNG, base64');
            $table->longText('webp_small')->comment('Small WebP, base64');
            $table->longText('webp_large')->comment('Large WebP, base64');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['slot', 'deleted_at']);
        });
    }
};
