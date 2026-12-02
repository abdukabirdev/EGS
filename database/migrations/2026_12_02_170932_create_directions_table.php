<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Shipping directions (China, Turkey, Russia…): landing pages of their own at /directions/{slug}, the pages people
     * reach searching for "freight from China to Uzbekistan".
     */
    public function up(): void
    {
        Schema::create('directions', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('country');
            $table->json('title');
            $table->json('summary')->nullable();
            $table->json('intro')->nullable();
            $table->json('transit_time')->nullable();
            $table->json('overview_heading')->nullable();
            $table->json('overview_body')->nullable();
            $table->json('facts')->nullable();
            $table->json('options_heading')->nullable();
            $table->json('options_intro')->nullable();
            $table->json('options')->nullable();
            $table->json('faqs')->nullable();
            $table->json('seo_title')->nullable();
            $table->json('seo_description')->nullable();
            $table->string('image')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('directions');
    }
};
