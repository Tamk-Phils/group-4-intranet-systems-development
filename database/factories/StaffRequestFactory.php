<?php

namespace Database\Factories;

use App\Models\StaffRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StaffRequest>
 */
class StaffRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'department_id' => null,
            'type' => fake()->randomElement(['leave', 'equipment', 'document_access', 'general']),
            'subject' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'status' => 'pending',
        ];
    }
}
