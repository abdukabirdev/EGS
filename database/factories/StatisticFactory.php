<?php

namespace Database\Factories;

use App\Enums\StatisticIcon;
use App\Models\Statistic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Statistic>
 */
class StatisticFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'label' => ['en' => fake()->words(2, true), 'ru' => fake()->words(2, true), 'uz' => fake()->words(2, true)],
            'value' => fake()->numberBetween(5, 900).'+',
            'caption' => ['en' => fake()->sentence(4)],
            'icon' => fake()->randomElement(StatisticIcon::cases()),
            'sort_order' => fake()->numberBetween(0, 10),
            'show_on_home' => true,
            'show_on_about' => true,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the statistic is hidden from the website.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
