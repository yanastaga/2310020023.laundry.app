<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => ServiceCategory::factory(),
            'code' => fake()->unique()->bothify('TST-####'),
            'name' => fake()->words(2, true),
            'unit' => fake()->randomElement(Service::UNITS),
            'base_price' => fake()->numberBetween(5000, 100000),
            'minimum_quantity' => 1,
            'quantity_step' => 1,
            'estimated_hours' => fake()->numberBetween(24, 120),
            'is_active' => true,
        ];
    }
}
