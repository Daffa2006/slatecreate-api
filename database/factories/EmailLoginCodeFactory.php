<?php

namespace Database\Factories;

use App\Models\EmailLoginCode;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<EmailLoginCode>
 */
class EmailLoginCodeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'code_hash' => Hash::make('123456'),
            'expires_at' => now()->addMinutes(EmailLoginCode::LIFETIME_MINUTES),
        ];
    }

    /**
     * Indicate that the code has expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subMinute(),
        ]);
    }

    /**
     * Indicate that the code has used up all of its attempts.
     */
    public function exhausted(): static
    {
        return $this->state(fn (array $attributes) => [
            'attempts' => EmailLoginCode::MAX_ATTEMPTS,
        ]);
    }
}
