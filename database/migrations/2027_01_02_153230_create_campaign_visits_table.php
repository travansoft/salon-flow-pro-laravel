<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_visits', function (Blueprint $table): void {
            $table->comment('Platform-wide daily totals of campaign link opens. Holds nothing about visitors.');
            $table->id();
            $table->date('visit_date')->comment('India time');
            $table->string('utm_source', 80);
            $table->string('utm_medium', 80)->default('');
            $table->string('utm_campaign', 80)->default('');
            $table->string('utm_content', 80)->default('');
            $table->unsignedInteger('visits')->default(0);
            $table->boolean('is_new')->default(false)->comment('Tag combination first seen on this date');

            $table->unique(['visit_date', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_content'], 'campaign_visits_day_tags_unique');
            $table->index(['utm_source', 'utm_medium', 'utm_campaign', 'utm_content'], 'campaign_visits_tags_index');
        });
    }
};
