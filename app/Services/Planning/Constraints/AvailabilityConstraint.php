<?php

namespace App\Services\Planning\Constraints;

use App\Models\EmployeeAvailability;
use App\Models\ScheduleAssignment;
use App\Services\Planning\ConstraintViolation;
use App\Services\Planning\Contracts\GenerationConstraint;
use App\Services\Planning\GenerationContext;

/**
 * RULES.md §2, règle 4 : disponibilité de l'employé.
 *
 * Décision K3 (validée) : un employé est disponible par défaut. Les lignes
 * employee_availabilities ne servent qu'à déclarer des exceptions
 * d'indisponibilité ponctuelle (available=false) ; l'absence de ligne pour
 * une date donnée ne bloque jamais une affectation.
 */
final class AvailabilityConstraint implements GenerationConstraint
{
    public function check(GenerationContext $context): ?ConstraintViolation
    {
        if ($context->isRestDay || $context->startAt === null || $context->endAt === null) {
            return null;
        }

        $blocked = EmployeeAvailability::query()
            ->where('employee_id', $context->employee->id)
            ->where('date', $context->date->toDateString())
            ->where('available', false)
            ->where(function ($query) use ($context) {
                $query->whereNull('start_time')
                    ->orWhere(function ($query) use ($context) {
                        $query->where('start_time', '<', $context->endAt->format('H:i:s'))
                            ->where('end_time', '>', $context->startAt->format('H:i:s'));
                    });
            })
            ->exists();

        if ($blocked) {
            return new ConstraintViolation(
                ScheduleAssignment::REASON_INDISPONIBILITE,
                "L'employé a déclaré une indisponibilité sur ce créneau."
            );
        }

        return null;
    }
}
