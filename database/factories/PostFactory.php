<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(6);

        return [
            'title' => ['en' => $title, 'ru' => fake()->sentence(6), 'uz' => fake()->sentence(6)],
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
            'post_category_id' => PostCategory::factory(),
            'image' => null,
            'image_caption' => null,
            'excerpt' => ['en' => fake()->sentence(20)],
            'content' => collect(['en', 'ru', 'uz'])->mapWithKeys(fn (string $locale): array => [$locale => collect(range(1, 4))->map(fn (): string => '<p>'.fake()->paragraph().'</p>')->implode('')])->all(),
            'is_published' => true,
            'is_featured' => false,
            'published_at' => fake()->dateTimeBetween('-1 year', '-1 day'),
        ];
    }

    /**
     * Indicate that the post is pinned to the top of the news page.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
        ]);
    }

    /**
     * Indicate that the post is a draft.
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => false,
        ]);
    }

    /**
     * Indicate that the post is scheduled for a future date.
     */
    public function scheduled(): static
    {
        return $this->state(fn (array $attributes) => [
            'published_at' => now()->addWeek(),
        ]);
    }
}
