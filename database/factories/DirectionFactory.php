<?php

namespace Database\Factories;

use App\Enums\FeatureIcon;
use App\Models\Direction;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Direction>
 */
class DirectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $country = ucfirst(fake()->unique()->word());

        return [
            'slug' => Str::slug($country),
            'country' => ['en' => $country, 'ru' => fake()->word(), 'uz' => fake()->word()],
            'title' => ['en' => "Freight from {$country} to Uzbekistan", 'ru' => fake()->sentence(4), 'uz' => fake()->sentence(4)],
            'summary' => ['en' => fake()->sentence(12)],
            'intro' => ['en' => fake()->sentence(14)],
            'transit_time' => ['en' => '10–20 days'],
            'overview_heading' => ['en' => fake()->sentence(8)],
            'overview_body' => ['en' => fake()->paragraphs(2, true), 'ru' => fake()->paragraphs(2, true), 'uz' => fake()->paragraphs(2, true)],
            'facts' => [
                ['label' => ['en' => 'Transit time'], 'value' => ['en' => '10–20 days']],
            ],
            'options_heading' => ['en' => fake()->sentence(4)],
            'options_intro' => ['en' => fake()->sentence(10)],
            'options' => [
                ['icon' => FeatureIcon::Truck->value, 'title' => ['en' => 'Road freight'], 'text' => ['en' => fake()->sentence(10)]],
            ],
            'faqs' => [],
            'image' => null,
            'sort_order' => fake()->numberBetween(0, 10),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the direction is hidden from the website.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
