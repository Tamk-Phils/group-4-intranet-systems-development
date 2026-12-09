<?php

namespace Database\Factories;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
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
            'title' => fake()->sentence(6),
            'category' => fake()->randomElement(['general', 'urgent', 'policy', 'event', 'it']),
            'visibility' => 'organization',
            'status' => 'published',
            'body' => fake()->paragraphs(2, true),
            'is_pinned' => false,
            'approval_status' => 'approved',
            'published_at' => now(),
            'expires_at' => null,
        ];
    }

    /**
     * Mark the announcement as awaiting admin approval.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'approval_status' => 'pending',
            'status' => 'pending',
        ]);
    }

    /**
     * Mark the announcement as pinned.
     */
    public function pinned(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_pinned' => true,
        ]);
    }
}
