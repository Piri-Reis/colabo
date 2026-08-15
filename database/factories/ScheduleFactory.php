<?php

namespace Database\Factories;

use App\Models\Laboratory;
use App\Models\Rotation;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-1 month', 'now')->format('Y-m-d');

        return [
            'laboratory_id' => Laboratory::factory(),
            'rotation_id' => Rotation::factory(),
            'start_date' => $startDate,
            'end_date' => date('Y-m-d', strtotime($startDate.' +6 days')),
            'status' => Schedule::STATUS_BROUILLON,
            'version' => 1,
            'created_by' => User::factory(),
        ];
    }
}
