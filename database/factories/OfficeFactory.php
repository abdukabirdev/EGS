<?php

namespace Database\Factories;

use App\Models\Office;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Office>
 */
class OfficeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'city' => ['en' => fake()->city()],
            'address' => ['en' => fake()->streetAddress()],
            'phone' => fake()->e164PhoneNumber(),
            'email' => fake()->safeEmail(),
            'working_hours' => ['en' => 'Mon–Fri, 09:00–18:00'],
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'is_head_office' => false,
            'sort_order' => fake()->numberBetween(0, 10),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the office is the company headquarters.
     */
    public function headOffice(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_head_office' => true,
        ]);
    }

    /**
     * Indicate that the office is hidden from the website.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
