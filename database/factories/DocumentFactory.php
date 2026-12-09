<?php

namespace Database\Factories;

use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Document>
 */
class DocumentFactory extends Factory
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
            'title' => fake()->sentence(4),
            'description' => fake()->sentence(12),
            'category' => fake()->randomElement(['policy', 'handbook', 'template', 'report']),
            'visibility' => 'organization',
            'original_filename' => fake()->slug(2).'.pdf',
            'storage_path' => 'teamboard-documents/'.fake()->uuid().'.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => fake()->numberBetween(10240, 2048000),
            'download_count' => 0,
            'is_public_to_staff' => true,
            'approval_status' => 'approved',
        ];
    }

    /**
     * Mark the document as awaiting admin approval.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'approval_status' => 'pending',
        ]);
    }
}
