<?php

namespace Database\Factories;

use App\Models\Post;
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
            'category' => ['en' => fake()->words(2, true)],
            'image' => null,
            'excerpt' => ['en' => fake()->sentence(20)],
            'content' => ['en' => fake()->paragraphs(4, true)],
            'is_published' => true,
            'published_at' => fake()->dateTimeBetween('-1 year', '-1 day'),
        ];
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
