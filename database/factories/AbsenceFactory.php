<?php

namespace Database\Factories;

use App\Models\Absence;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Absence>
 */
class AbsenceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('now', '+3 months');
        $end = (clone $start)->modify('+'.fake()->numberBetween(1, 5).' days');

        return [
            'employee_id' => Employee::factory(),
            'type' => Absence::TYPE_CONGE,
            'start_datetime' => $start,
            'end_datetime' => $end,
            'status' => Absence::STATUS_VALIDE,
            'comment' => fake()->optional()->sentence(),
        ];
    }
}
