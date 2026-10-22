<?php

namespace Database\Factories;

use App\Enums\QuoteRequestStatus;
use App\Models\QuoteRequest;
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
            'name' => fake()->name(),
            'company' => fake()->optional()->company(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->e164PhoneNumber(),
            'origin' => fake()->city(),
            'destination' => fake()->city(),
            'solution_id' => null,
            'cargo_details' => fake()->optional()->sentence(),
            'status' => QuoteRequestStatus::New,
            'locale' => 'en',
            'ip_address' => fake()->ipv4(),
        ];
    }
}
