<?php

namespace Database\Factories;

use App\Models\Rotation;
use App\Models\RotationWeek;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RotationWeek>
 */
class RotationWeekFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rotation_id' => Rotation::factory(),
            'week_number' => 1,
        ];
    }
}
