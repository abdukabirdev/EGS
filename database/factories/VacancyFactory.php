<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vacancy>
 */
class VacancyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'title' => ['en' => fake()->jobTitle()],
            'description' => ['en' => fake()->sentence(14)],
            'location' => ['en' => 'Tashkent'],
            'employment_type' => ['en' => 'Full-time'],
            'apply_url' => 'https://hh.uz/vacancy/'.fake()->randomNumber(8),
            'sort_order' => fake()->numberBetween(0, 10),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the position is closed.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
