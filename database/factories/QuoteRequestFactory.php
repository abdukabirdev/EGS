<?php

namespace Database\Factories;

use App\Enums\CargoType;
use App\Enums\QuoteRequestSource;
use App\Enums\QuoteRequestStatus;
use App\Models\QuoteRequest;
use App\Models\Solution;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuoteRequest>
 */
class QuoteRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'source' => QuoteRequestSource::QuotePage,
            'name' => fake()->name(),
            'company' => fake()->optional()->company(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->e164PhoneNumber(),
            'origin_country' => fake()->country(),
            'origin_city' => fake()->city(),
            'destination_country' => 'Uzbekistan',
            'destination_city' => 'Tashkent',
            'solution_id' => null,
            'cargo_type' => fake()->randomElement(CargoType::cases()),
            'cargo_name' => fake()->words(2, true),
            'weight' => fake()->numberBetween(50, 20000),
            'places' => fake()->numberBetween(1, 40),
            'comment' => fake()->optional()->sentence(),
            'status' => QuoteRequestStatus::New,
            'locale' => 'en',
            'ip_address' => fake()->ipv4(),
        ];
    }

    /**
     * Indicate that the request came from the quick form of a service page (route, cargo and a phone number only).
     */
    public function fromServicePage(): static
    {
        return $this->state(fn (array $attributes) => [
            'source' => QuoteRequestSource::ServicePage,
            'solution_id' => Solution::factory(),
            'name' => null,
            'company' => null,
            'email' => null,
            'origin_city' => null,
            'destination_city' => null,
            'cargo_name' => null,
            'places' => null,
            'comment' => null,
        ]);
    }
}
