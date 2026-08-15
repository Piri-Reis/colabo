<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\Replacement;
use App\Models\ScheduleAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Replacement>
 */
class ReplacementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'schedule_assignment_id' => ScheduleAssignment::factory(),
            'absent_employee_id' => Employee::factory(),
            'replacement_employee_id' => Employee::factory(),
            'reason' => null,
            'status' => Replacement::STATUS_ACCEPTE,
            'created_by' => User::factory(),
        ];
    }
}
