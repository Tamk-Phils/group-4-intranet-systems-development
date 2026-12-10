<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\StoreItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StoreItem>
 */
class StoreItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => strtoupper('TB-'.$this->faker->unique()->bothify('???-###')),
            'name' => $this->faker->words(3, true),
            'category' => $this->faker->randomElement(StoreItem::CATEGORIES),
            'description' => $this->faker->sentence(),
            'price_cents' => $this->faker->numberBetween(2500, 45000),
            'stock' => $this->faker->numberBetween(5, 40),
            'is_active' => true,
            'department_id' => Department::factory(),
        ];
    }
}
