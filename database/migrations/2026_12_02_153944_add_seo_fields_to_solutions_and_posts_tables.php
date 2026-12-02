<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Service and news pages get their own title and description for search engines, in every language.
     */
    public function up(): void
    {
        foreach (['solutions', 'posts'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->json('seo_title')->nullable();
                $table->json('seo_description')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['solutions', 'posts'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn(['seo_title', 'seo_description']);
            });
        }
    }
};
