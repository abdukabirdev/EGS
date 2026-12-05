<?php

namespace Database\Factories;

use App\Enums\FeatureIcon;
use App\Models\Solution;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Solution>
 */
class SolutionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = ucfirst(fake()->unique()->word()).' Freight';

        return [
            'title' => ['en' => $title, 'ru' => fake()->word(), 'uz' => fake()->word()],
            'slug' => Str::slug($title),
            'icon' => fake()->randomElement([FeatureIcon::Truck, FeatureIcon::Plane, FeatureIcon::Ship, FeatureIcon::Train]),
            'description' => ['en' => fake()->sentence(12), 'ru' => fake()->sentence(12), 'uz' => fake()->sentence(12)],
            'summary' => ['en' => fake()->sentence(12)],
            'intro' => ['en' => fake()->sentence(14)],
            'transit_time' => ['en' => '5–14 days'],
            'best_for' => ['en' => fake()->words(3, true)],
            'overview_heading' => ['en' => fake()->sentence(10)],
            'overview_body' => ['en' => fake()->paragraphs(2, true), 'ru' => fake()->paragraphs(2, true), 'uz' => fake()->paragraphs(2, true)],
            'facts' => [
                ['label' => ['en' => 'Transit time'], 'value' => ['en' => '5–14 days']],
                ['label' => ['en' => 'Coverage'], 'value' => ['en' => '30+ countries']],
            ],
            'advantages_heading' => ['en' => fake()->sentence(4)],
            'advantages_intro' => ['en' => fake()->sentence(10)],
            'advantages' => [
                ['icon' => FeatureIcon::Bolt->value, 'title' => ['en' => 'Fast delivery'], 'text' => ['en' => fake()->sentence(10)]],
            ],
            'quote_heading' => ['en' => fake()->sentence(6)],
            'image' => null,
            'sort_order' => fake()->numberBetween(0, 10),
            'show_on_home' => true,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the service is only shown in the home page slider, not in the catalog.
     */
    public function homeOnly(): static
    {
        return $this->state(fn (array $attributes) => [
            'show_on_home' => true,
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the solution is hidden from the website: neither in the catalog nor on the home page.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'show_on_home' => false,
            'is_active' => false,
        ]);
    }
}
