<?php

namespace App\Services\Planning\Constraints;

use App\Models\ScheduleAssignment;
use App\Services\Planning\ConstraintViolation;
use App\Services\Planning\Contracts\GenerationConstraint;
use App\Services\Planning\GenerationContext;
use App\Services\PositionService;

/**
 * RULES.md §2, règle 9 : l'employé doit posséder, au niveau requis, toutes
 * les compétences exigées par le poste. Réutilise
 * PositionService::hasRequiredSkills().
 */
final class SkillConstraint implements GenerationConstraint
{
    public function __construct(
        private readonly PositionService $positionService,
    ) {}

    public function check(GenerationContext $context): ?ConstraintViolation
    {
        if ($context->isRestDay || $context->position === null) {
            return null;
        }

        if (! $this->positionService->hasRequiredSkills($context->position, $context->employee)) {
            return new ConstraintViolation(
                ScheduleAssignment::REASON_COMPETENCE_MANQUANTE,
                'Une compétence requise par ce poste est absente ou insuffisante.'
            );
        }

        return null;
    }
}
