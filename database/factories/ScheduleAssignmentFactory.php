<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\Schedule;
use App\Models\ScheduleAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduleAssignment>
 */
class ScheduleAssignmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'schedule_id' => Schedule::factory(),
            'employee_id' => Employee::factory(),
            'position_id' => null,
            'position_schedule_id' => null,
            'date' => fake()->dateTimeBetween('-1 month', 'now')->format('Y-m-d'),
            'is_rest_day' => true,
            'status' => ScheduleAssignment::STATUS_PREVU,
            'source' => ScheduleAssignment::SOURCE_AUTOMATIQUE,
        ];
    }
}
