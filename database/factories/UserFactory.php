<?php

namespace Database\Factories;

use App\Enums\MemberStatus;
use App\Enums\Role;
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
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'age' => fake()->numberBetween(22, 70),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => Role::Member,
            'status' => MemberStatus::Pending,
            'must_change_password' => false,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => Role::Admin]);
    }

    public function organizer(): static
    {
        return $this->state(['role' => Role::Organizer]);
    }

    public function approved(): static
    {
        return $this->state(['status' => MemberStatus::Approved]);
    }

    public function pending(): static
    {
        return $this->state(['status' => MemberStatus::Pending]);
    }

    public function rejected(): static
    {
        return $this->state(['status' => MemberStatus::Rejected]);
    }

    public function blocked(): static
    {
        return $this->state(['status' => MemberStatus::Blocked]);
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
