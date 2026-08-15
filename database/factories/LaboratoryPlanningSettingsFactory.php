<?php

namespace Database\Factories;

use App\Models\Laboratory;
use App\Models\LaboratoryPlanningSettings;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LaboratoryPlanningSettings>
 */
class LaboratoryPlanningSettingsFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'laboratory_id' => Laboratory::factory(),
            'min_rest_hours' => 11,
            'max_weekly_hours_mode' => LaboratoryPlanningSettings::MODE_ALERTE,
        ];
    }
}
