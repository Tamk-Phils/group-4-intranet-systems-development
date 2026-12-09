<?php

namespace Database\Factories;

use App\Models\Department;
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
            'role' => 'employee',
            'department_id' => Department::factory(),
            'job_title' => fake()->jobTitle(),
            'phone' => fake()->phoneNumber(),
            'office_location' => 'Building '.fake()->randomElement(['A', 'B', 'C']).' - Floor '.fake()->numberBetween(1, 5),
            'bio' => fake()->sentence(12),
            'is_active' => true,
            'approval_status' => 'approved',
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the user registration is awaiting admin approval.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
            'approval_status' => 'pending',
        ]);
    }

    /**
     * Indicate that the user is an administrator.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => 'admin',
            'job_title' => 'Intranet Administrator',
        ]);
    }

    /**
     * Indicate that the user is a department manager.
     */
    public function manager(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => 'manager',
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }
}
