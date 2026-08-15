<?php

namespace Database\Factories;

use App\Models\Laboratory;
use App\Models\Rotation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rotation>
 */
class RotationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'laboratory_id' => Laboratory::factory(),
            'name' => fake()->unique()->words(2, true),
            'description' => fake()->sentence(),
            'weeks_count' => fake()->randomElement(Rotation::WEEKS_COUNTS),
            'start_date' => fake()->dateTimeBetween('-1 month', 'now')->format('Y-m-d'),
            'active' => true,
        ];
    }
}
