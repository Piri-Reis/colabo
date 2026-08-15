<?php

namespace App\Services\Planning\Constraints;

use App\Models\ScheduleAssignment;
use App\Services\Planning\ConstraintViolation;
use App\Services\Planning\Contracts\GenerationConstraint;
use App\Services\Planning\GenerationContext;
use App\Services\PositionService;

/**
 * RULES.md §2, règle 8 : le profil de l'employé doit être compatible avec le
 * poste. Réutilise PositionService::hasCompatibleProfile() (décision K1 :
 * un seul profil par employé, comme le code existant).
 */
final class ProfileConstraint implements GenerationConstraint
{
    public function __construct(
        private readonly PositionService $positionService,
    ) {}

    public function check(GenerationContext $context): ?ConstraintViolation
    {
        if ($context->isRestDay || $context->position === null) {
            return null;
        }

        if (! $this->positionService->hasCompatibleProfile($context->position, $context->employee)) {
            return new ConstraintViolation(
                ScheduleAssignment::REASON_PROFIL_INCOMPATIBLE,
                "Le profil de l'employé n'est pas compatible avec ce poste."
            );
        }

        return null;
    }
}
