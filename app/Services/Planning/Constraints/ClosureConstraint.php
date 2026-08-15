<?php

namespace App\Services\Planning\Constraints;

use App\Models\ScheduleAssignment;
use App\Services\Planning\ConstraintViolation;
use App\Services\Planning\Contracts\GenerationConstraint;
use App\Services\Planning\GenerationContext;

/**
 * RULES.md §2, règle 1 : fermeture du laboratoire (inactif, fermeture
 * exceptionnelle, ou jour de la semaine non ouvert). Distinct de la règle 2
 * (jour férié) même si les deux sont résolus par le même appel à
 * LaboratoryService::closureReasonOn() en amont.
 */
final class ClosureConstraint implements GenerationConstraint
{
    public function check(GenerationContext $context): ?ConstraintViolation
    {
        if ($context->dayClosureReason === ScheduleAssignment::REASON_LABORATOIRE_FERME) {
            return new ConstraintViolation(
                ScheduleAssignment::REASON_LABORATOIRE_FERME,
                'Le laboratoire est fermé à cette date.'
            );
        }

        return null;
    }
}
