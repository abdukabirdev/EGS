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
     *
     * The free-text `category` of a post becomes a link to a news category (used by the filter on the news page);
     * existing categories are moved over as they are.
     */
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->foreignId('post_category_id')->nullable()->after('slug')->constrained()->nullOnDelete();
            $table->json('image_caption')->nullable()->after('image');
            $table->boolean('is_featured')->default(false)->after('is_published');
        });

        $categoryIds = [];

        DB::table('posts')->whereNotNull('category')->orderBy('id')->each(function (object $post) use (&$categoryIds): void {
            $name = json_decode($post->category, true);
            $slug = Str::slug($name['en'] ?? '');

            if ($slug === '') {
                return;
            }

            $categoryIds[$slug] ??= DB::table('post_categories')->insertGetId([
                'name' => json_encode($name, JSON_UNESCAPED_UNICODE),
                'slug' => $slug,
                'sort_order' => count($categoryIds),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('posts')->where('id', $post->id)->update(['post_category_id' => $categoryIds[$slug]]);
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->json('category')->nullable()->after('slug');
        });

        DB::table('posts')
            ->join('post_categories', 'post_categories.id', '=', 'posts.post_category_id')
            ->select('posts.id', 'post_categories.name')
            ->orderBy('posts.id')
            ->each(fn (object $post) => DB::table('posts')->where('id', $post->id)->update(['category' => $post->name]));

        Schema::table('posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('post_category_id');
            $table->dropColumn(['image_caption', 'is_featured']);
        });
    }
};
