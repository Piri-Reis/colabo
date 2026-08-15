<?php

namespace App\Services\Planning\Constraints;

use App\Models\Absence;
use App\Models\ScheduleAssignment;
use App\Services\Planning\ConstraintViolation;
use App\Services\Planning\Contracts\GenerationConstraint;
use App\Services\Planning\GenerationContext;

/**
 * RULES.md §2, règle 3 : l'employé ne doit pas être en congé/absence actif
 * pendant la fenêtre horaire de l'affectation candidate. Réutilise les
 * scopes déjà définis sur Absence (scopeActive/scopeOverlapping).
 */
final class AbsenceConstraint implements GenerationConstraint
{
    public function check(GenerationContext $context): ?ConstraintViolation
    {
        if ($context->isRestDay || $context->startAt === null || $context->endAt === null) {
            return null;
        }

        $overlaps = Absence::query()
            ->where('employee_id', $context->employee->id)
            ->active()
            ->overlapping($context->startAt->toDateTimeString(), $context->endAt->toDateTimeString())
            ->exists();

        if ($overlaps) {
            return new ConstraintViolation(
                ScheduleAssignment::REASON_ABSENCE,
                "L'employé est en congé ou en absence à cette date."
            );
        }

        return null;
    }
}
