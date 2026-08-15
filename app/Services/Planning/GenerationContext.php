<?php

namespace App\Services\Planning;

use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\LaboratoryPlanningSettings;
use App\Models\Position;
use App\Models\PositionSchedule;
use App\Models\ScheduleAssignment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Transporte, pour une ligne candidate du pipeline de contraintes
 * (RULES.md §2), tout ce dont une contrainte a besoin pour se prononcer.
 * Ne dépend jamais de Livewire ni de l'authentification (CLAUDE.md §5) :
 * uniquement des modèles nécessaires au calcul.
 */
final class GenerationContext
{
    public readonly ?Carbon $startAt;

    public readonly ?Carbon $endAt;

    /**
     * @param  Collection<int, ScheduleAssignment>  $priorAssignments  Affectations déjà
     *                                                                 décidées pour cet employé plus tôt dans la génération/le recalcul en
     *                                                                 cours (chevauchement, repos minimum, temps de travail hebdomadaire).
     */
    public function __construct(
        public readonly Employee $employee,
        public readonly Carbon $date,
        public readonly Laboratory $laboratory,
        public readonly ?Position $position,
        public readonly ?PositionSchedule $positionSchedule,
        public readonly ?LaboratoryPlanningSettings $settings,
        public readonly bool $isRestDay,
        public readonly ?string $dayClosureReason,
        public readonly Collection $priorAssignments,
    ) {
        $this->startAt = $positionSchedule !== null
            ? $date->copy()->setTimeFromTimeString($positionSchedule->start_time->format('H:i:s'))
            : null;

        $this->endAt = $positionSchedule !== null
            ? $date->copy()->setTimeFromTimeString($positionSchedule->end_time->format('H:i:s'))
            : null;
    }
}
