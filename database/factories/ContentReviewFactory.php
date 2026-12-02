<?php

namespace Database\Factories;

use App\Models\ContentReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContentReview>
 */
class ContentReviewFactory extends Factory
{
    /**
     * Define the model's default state: a ready tab of a page of texts.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'section' => fake()->unique()->slug(2).'.'.fake()->slug(1),
            'user_id' => User::factory(),
        ];
    }
}
