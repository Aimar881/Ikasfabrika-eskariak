<?php

namespace Database\Factories;

use App\Enums\Rola;
use App\Models\Saila;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'saila_id' => Saila::factory(),
            'rola' => Rola::Kidea,
            'aktibo' => true,
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['rola' => Rola::Administratzailea, 'saila_id' => null]);
    }

    public function sailean(Saila $saila): static
    {
        return $this->state(fn () => ['saila_id' => $saila->id]);
    }

    public function desaktibatua(): static
    {
        return $this->state(fn () => ['aktibo' => false]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
