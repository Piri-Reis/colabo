<?php

namespace App\Services\Planning\Constraints;

use App\Models\ScheduleAssignment;
use App\Services\Planning\ConstraintViolation;
use App\Services\Planning\Contracts\GenerationConstraint;
use App\Services\Planning\GenerationContext;

/**
 * RULES.md §2, règle 5 : un employé ne peut pas avoir deux affectations dont
 * les horaires se chevauchent le même jour.
 */
final class OverlapConstraint implements GenerationConstraint
{
    public function check(GenerationContext $context): ?ConstraintViolation
    {
        if ($context->isRestDay || $context->startAt === null || $context->endAt === null) {
            return null;
        }

        $overlaps = $context->priorAssignments
            ->filter(fn (ScheduleAssignment $assignment) => ! $assignment->is_rest_day
                && $assignment->start_time !== null
                && $assignment->end_time !== null
                && $assignment->date->isSameDay($context->date)
                && in_array($assignment->status, [ScheduleAssignment::STATUS_PREVU, ScheduleAssignment::STATUS_CONFIRME], true))
            ->contains(fn (ScheduleAssignment $assignment) => $assignment->start_time->format('H:i:s') < $context->endAt->format('H:i:s')
                && $assignment->end_time->format('H:i:s') > $context->startAt->format('H:i:s'));

        if ($overlaps) {
            return new ConstraintViolation(
                ScheduleAssignment::REASON_CHEVAUCHEMENT,
                'Chevauchement avec une autre affectation du même jour.'
            );
        }

        return null;
    }
}
