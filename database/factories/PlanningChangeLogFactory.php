<?php

namespace Database\Factories;

use App\Models\PlanningChangeLog;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanningChangeLog>
 */
class PlanningChangeLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'schedule_id' => Schedule::factory(),
            'user_id' => User::factory(),
            'action' => 'generate',
            'entity_type' => Schedule::class,
            'entity_id' => null,
            'reason' => null,
        ];
    }
}
