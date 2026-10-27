<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('statistics', function (Blueprint $table) {
            $table->json('caption')->nullable()->after('value');
            $table->boolean('show_on_home')->default(true)->after('sort_order');
            $table->boolean('show_on_about')->default(true)->after('show_on_home');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('statistics', function (Blueprint $table) {
            $table->dropColumn(['caption', 'show_on_home', 'show_on_about']);
        });
    }
};
