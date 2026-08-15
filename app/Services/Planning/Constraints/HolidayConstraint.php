<?php

namespace App\Services\Planning\Constraints;

use App\Models\ScheduleAssignment;
use App\Services\Planning\ConstraintViolation;
use App\Services\Planning\Contracts\GenerationConstraint;
use App\Services\Planning\GenerationContext;

/**
 * RULES.md §2, règle 2 : jour férié sans exception d'ouverture explicite
 * pour ce laboratoire (CLAUDE.md §8-9).
 */
final class HolidayConstraint implements GenerationConstraint
{
    public function check(GenerationContext $context): ?ConstraintViolation
    {
        if ($context->dayClosureReason === ScheduleAssignment::REASON_JOUR_FERIE) {
            return new ConstraintViolation(
                ScheduleAssignment::REASON_JOUR_FERIE,
                "C'est un jour férié et le laboratoire n'a pas d'ouverture exceptionnelle pour cette date."
            );
        }

        return null;
    }
}
