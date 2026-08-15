<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\RotationAssignment;
use App\Models\RotationWeek;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RotationAssignment>
 */
class RotationAssignmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rotation_week_id' => RotationWeek::factory(),
            'employee_id' => Employee::factory(),
            'day_of_week' => fake()->numberBetween(1, 5),
            'position_id' => null,
            'position_schedule_id' => null,
            'is_rest_day' => true,
        ];
    }
}
