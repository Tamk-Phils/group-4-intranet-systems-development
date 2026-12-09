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
            'employee_code' => 'EMP-'.strtoupper(fake()->unique()->bothify('###??')),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => User::ROLE_EMPLOYEE,
            'department_id' => Department::factory(),
            'manager_id' => null,
            'job_title' => fake()->jobTitle(),
            'phone' => fake()->phoneNumber(),
            'office_location' => 'Building '.fake()->randomElement(['A', 'B', 'C']).' - Floor '.fake()->numberBetween(1, 5),
            'bio' => fake()->sentence(12),
            'hired_at' => fake()->dateTimeBetween('-4 years', '-1 month')->format('Y-m-d'),
            'is_active' => true,
            'approval_status' => 'approved',
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the user is a Super Administrator.
     */
    public function superAdmin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => User::ROLE_SUPER_ADMIN,
            'job_title' => 'Super Administrator',
        ]);
    }

    /**
     * Indicate that the user is an Administrator.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => User::ROLE_ADMIN,
            'job_title' => 'Intranet Administrator',
        ]);
    }

    /**
     * Indicate that the user is a Department Head.
     */
    public function departmentHead(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => User::ROLE_DEPARTMENT_HEAD,
            'job_title' => 'Department Head',
        ]);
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
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }
}
