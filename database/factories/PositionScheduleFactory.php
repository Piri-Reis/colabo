<?php

namespace Database\Factories;

use App\Models\Position;
use App\Models\PositionSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PositionSchedule>
 */
class PositionScheduleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'position_id' => Position::factory(),
            'day_of_week' => fake()->numberBetween(1, 5),
            'start_time' => '07:30',
            'end_time' => '12:30',
            'minimum_staff' => 1,
            'maximum_staff' => null,
            'active' => true,
        ];
    }
}
