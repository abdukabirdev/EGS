<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\TeamMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeamMember>
 */
class TeamMemberFactory extends Factory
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
            'name' => fake()->name(),
            'position' => ['en' => fake()->jobTitle()],
            'photo' => null,
            'linkedin_url' => null,
            'is_leader' => false,
            'sort_order' => fake()->numberBetween(0, 10),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the employee is shown in the "Leadership" block of the about page.
     */
    public function leader(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_leader' => true,
            'linkedin_url' => 'https://www.linkedin.com/in/'.fake()->userName(),
        ]);
    }

    /**
     * Indicate that the employee is hidden from the website.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
