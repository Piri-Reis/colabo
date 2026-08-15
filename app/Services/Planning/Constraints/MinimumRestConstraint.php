<?php

namespace App\Services\Planning\Constraints;

use App\Models\ScheduleAssignment;
use App\Services\Planning\ConstraintViolation;
use App\Services\Planning\Contracts\GenerationConstraint;
use App\Services\Planning\GenerationContext;

/**
 * RULES.md §2, règle 6 et §15 : temps de repos minimum entre deux journées
 * de travail. Paramètre laboratory_planning_settings.min_rest_hours
 * (décision K4) : si non configuré, la règle n'est pas appliquée.
 */
final class MinimumRestConstraint implements GenerationConstraint
{
    public function check(GenerationContext $context): ?ConstraintViolation
    {
        if ($context->isRestDay
            || $context->startAt === null
            || $context->settings?->min_rest_hours === null) {
            return null;
        }

        $previous = $context->priorAssignments
            ->filter(fn (ScheduleAssignment $a) => ! $a->is_rest_day
                && $a->end_time !== null
                && $a->date->lt($context->date)
                && in_array($a->status, [ScheduleAssignment::STATUS_PREVU, ScheduleAssignment::STATUS_CONFIRME], true))
            ->sortByDesc(fn (ScheduleAssignment $a) => $a->date->toDateString().' '.$a->end_time->format('H:i:s'))
            ->first();

        if ($previous === null) {
            return null;
        }

        $previousEnd = $previous->date->copy()->setTimeFromTimeString($previous->end_time->format('H:i:s'));
        $restHours = $previousEnd->diffInMinutes($context->startAt, false) / 60;

        if ($restHours < $context->settings->min_rest_hours) {
            return new ConstraintViolation(
                ScheduleAssignment::REASON_REPOS_MINIMUM,
                'Le repos minimum entre deux journées de travail n\'est pas respecté.'
            );
        }

        return null;
    }
}
