<?php

namespace Database\Factories;

use App\Models\Laboratory;
use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Position>
 */
class PositionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'laboratory_id' => Laboratory::factory(),
            'name' => fake()->unique()->words(2, true),
            'code' => fake()->unique()->bothify('POS-????'),
            'description' => fake()->sentence(),
            'active' => true,
        ];
    }
}
