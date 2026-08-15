<?php

namespace App\Services\Planning;

use App\Models\Rotation;
use App\Models\RotationAssignment;
use App\Services\RotationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Résout, pour une date donnée, les lignes du gabarit de rotation (RULES.md
 * §13) qui s'appliquent ce jour-là. Ne fait aucune sélection : le gabarit
 * fixe déjà qui travaille quel poste — le moteur ne fait que le projeter sur
 * un calendrier réel (voir la conception validée, section J).
 */
final class RotationProjector
{
    public function __construct(
        private readonly RotationService $rotationService,
    ) {}

    /**
     * @return Collection<int, RotationAssignment>
     */
    public function assignmentsFor(Rotation $rotation, Carbon $date): Collection
    {
        $weekNumber = $this->rotationService->resolveActiveWeekNumber($rotation, $date);

        $week = $rotation->weeks()->where('week_number', $weekNumber)->first();

        if ($week === null) {
            return collect();
        }

        return $week->assignments()
            ->where('day_of_week', $date->dayOfWeek)
            ->orderBy('employee_id')
            ->with(['employee', 'position', 'positionSchedule'])
            ->get();
    }
}
