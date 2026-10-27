<?php

namespace Database\Factories;

use App\Enums\TransportMode;
use App\Models\ShippingRoute;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShippingRoute>
 */
class ShippingRouteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $days = fake()->numberBetween(3, 20);

        return [
            'origin' => ['en' => fake()->country()],
            'destination' => ['en' => 'Uzbekistan'],
            'transport_modes' => fake()->randomElements(TransportMode::cases(), 2),
            'transit_time' => ['en' => "{$days}–".($days + 6).' days'],
            'sort_order' => fake()->numberBetween(0, 10),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the route is hidden from the website.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
