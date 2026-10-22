<?php

namespace Database\Factories;

use App\Enums\AdvantageIcon;
use App\Models\Advantage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Advantage>
 */
class AdvantageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => ['en' => fake()->words(3, true), 'ru' => fake()->words(3, true), 'uz' => fake()->words(3, true)],
            'description' => ['en' => fake()->sentence(), 'ru' => fake()->sentence(), 'uz' => fake()->sentence()],
            'icon' => fake()->randomElement(AdvantageIcon::cases()),
            'image' => null,
            'sort_order' => fake()->numberBetween(0, 10),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the advantage is hidden from the website.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
