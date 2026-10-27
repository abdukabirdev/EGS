<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('solutions', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('title');
            $table->string('icon')->nullable()->after('slug');
            $table->json('summary')->nullable()->after('description');
            $table->json('intro')->nullable()->after('summary');
            $table->json('transit_time')->nullable()->after('intro');
            $table->json('best_for')->nullable()->after('transit_time');
            $table->json('overview_heading')->nullable()->after('best_for');
            $table->json('overview_body')->nullable()->after('overview_heading');
            $table->json('facts')->nullable()->after('overview_body');
            $table->json('advantages_heading')->nullable()->after('facts');
            $table->json('advantages_intro')->nullable()->after('advantages_heading');
            $table->json('advantages')->nullable()->after('advantages_intro');
            $table->json('quote_heading')->nullable()->after('advantages');
            $table->boolean('show_on_home')->default(true)->after('sort_order');
        });

        $usedSlugs = [];

        DB::table('solutions')->orderBy('id')->each(function (object $solution) use (&$usedSlugs): void {
            $slug = Str::slug(json_decode($solution->title, true)['en'] ?? '') ?: "solution-{$solution->id}";

            // Two services with the same title would break the unique index below.
            if (in_array($slug, $usedSlugs, true)) {
                $slug .= "-{$solution->id}";
            }

            $usedSlugs[] = $slug;

            DB::table('solutions')->where('id', $solution->id)->update(['slug' => $slug]);
        });

        Schema::table('solutions', function (Blueprint $table) {
            $table->unique('slug');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('solutions', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn([
                'slug', 'icon', 'summary', 'intro', 'transit_time', 'best_for', 'overview_heading', 'overview_body',
                'facts', 'advantages_heading', 'advantages_intro', 'advantages', 'quote_heading', 'show_on_home',
            ]);
        });
    }
};
