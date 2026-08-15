<?php

namespace App\Services\Planning;

use App\Services\Planning\Constraints\AbsenceConstraint;
use App\Services\Planning\Constraints\AvailabilityConstraint;
use App\Services\Planning\Constraints\ClosureConstraint;
use App\Services\Planning\Constraints\HolidayConstraint;
use App\Services\Planning\Constraints\MaxWorkTimeConstraint;
use App\Services\Planning\Constraints\MinimumRestConstraint;
use App\Services\Planning\Constraints\MinimumStaffingConstraint;
use App\Services\Planning\Constraints\OverlapConstraint;
use App\Services\Planning\Constraints\ProfileConstraint;
use App\Services\Planning\Constraints\SkillConstraint;
use App\Services\Planning\Contracts\GenerationConstraint;
use App\Services\PositionService;

/**
 * Exécute, dans l'ordre exact de RULES.md §2 (règles 1 à 10, toutes
 * bloquantes), une liste de contraintes et s'arrête à la première
 * violation. Ni Livewire ni l'authentification n'interviennent ici
 * (CLAUDE.md §5) : le pipeline est une fonction pure de son contexte.
 */
final class ConstraintPipeline
{
    /**
     * @param  array<int, GenerationConstraint>  $constraints
     */
    public function __construct(
        private readonly array $constraints,
    ) {}

    public static function default(PositionService $positionService): self
    {
        return new self([
            new ClosureConstraint,
            new HolidayConstraint,
            new AbsenceConstraint,
            new AvailabilityConstraint,
            new OverlapConstraint,
            new MinimumRestConstraint,
            new MaxWorkTimeConstraint,
            new ProfileConstraint($positionService),
            new SkillConstraint($positionService),
            new MinimumStaffingConstraint,
        ]);
    }

    public function run(GenerationContext $context): ?ConstraintViolation
    {
        foreach ($this->constraints as $constraint) {
            $violation = $constraint->check($context);

            if ($violation !== null) {
                return $violation;
            }
        }

        return null;
    }
}
