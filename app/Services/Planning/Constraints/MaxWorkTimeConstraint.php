<?php

namespace App\Services\Planning\Constraints;

use App\Models\LaboratoryPlanningSettings;
use App\Models\ScheduleAssignment;
use App\Services\Planning\ConstraintViolation;
use App\Services\Planning\Contracts\GenerationConstraint;
use App\Services\Planning\GenerationContext;

/**
 * RULES.md §2, règle 7 et §14 : temps de travail maximum. Le comportement
 * (bloquant ou simple alerte) dépend de
 * laboratory_planning_settings.max_weekly_hours_mode (décision K4). En mode
 * "alerte" (par défaut), cette contrainte ne bloque jamais.
 */
final class MaxWorkTimeConstraint implements GenerationConstraint
{
    public function check(GenerationContext $context): ?ConstraintViolation
    {
        if ($context->isRestDay || $context->startAt === null || $context->endAt === null) {
            return null;
        }

        $mode = $context->settings?->max_weekly_hours_mode ?? LaboratoryPlanningSettings::MODE_ALERTE;

        if ($mode !== LaboratoryPlanningSettings::MODE_BLOQUANT) {
            return null;
        }

        $weekStart = $context->date->copy()->startOfWeek();
        $weekEnd = $context->date->copy()->endOfWeek();

        $hoursThisWeek = $context->priorAssignments
            ->filter(fn (ScheduleAssignment $a) => ! $a->is_rest_day
                && $a->start_time !== null
                && $a->end_time !== null
                && $a->date->between($weekStart, $weekEnd)
                && in_array($a->status, [ScheduleAssignment::STATUS_PREVU, ScheduleAssignment::STATUS_CONFIRME], true))
            ->sum(fn (ScheduleAssignment $a) => $a->start_time->diffInMinutes($a->end_time) / 60);

        $candidateHours = $context->startAt->diffInMinutes($context->endAt) / 60;

        if (($hoursThisWeek + $candidateHours) > $context->employee->contract_hours_week) {
            return new ConstraintViolation(
                ScheduleAssignment::REASON_TEMPS_TRAVAIL_MAX,
                'Dépassement du temps de travail hebdomadaire contractuel.'
            );
        }

        return null;
    }
}
