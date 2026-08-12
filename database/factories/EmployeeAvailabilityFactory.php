<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\EmployeeAvailability;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeAvailability>
 */
class EmployeeAvailabilityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'date' => fake()->dateTimeBetween('now', '+3 months')->format('Y-m-d'),
            'start_time' => null,
            'end_time' => null,
            'available' => false,
            'reason' => fake()->sentence(),
        ];
    }
}
