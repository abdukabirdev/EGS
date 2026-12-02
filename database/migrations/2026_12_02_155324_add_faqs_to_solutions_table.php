<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A service page can answer the questions clients ask about it (timing, documents, cost), shown as a FAQ block and
     * given to search engines and AI assistants as structured data.
     */
    public function up(): void
    {
        Schema::table('solutions', function (Blueprint $table) {
            $table->json('faqs')->nullable()->after('quote_heading');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('solutions', function (Blueprint $table) {
            $table->dropColumn('faqs');
        });
    }
};
