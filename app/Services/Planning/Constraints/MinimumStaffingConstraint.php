<?php

namespace App\Services\Planning\Constraints;

use App\Services\Planning\ConstraintViolation;
use App\Services\Planning\Contracts\GenerationConstraint;
use App\Services\Planning\GenerationContext;

/**
 * RULES.md §2, règle 10 : effectif minimum du poste.
 *
 * Contrairement aux neuf autres, cette règle ne se prononce pas sur une
 * ligne isolée : elle ne peut être évaluée qu'une fois toutes les
 * affectations d'un (poste, horaire, date) connues. Elle reste dans le
 * pipeline pour documenter sa place dans l'ordre de RULES.md §2, mais ne
 * bloque jamais une ligne individuelle. Le manque d'effectif est calculé en
 * agrégat après génération par PlanningService::staffingAlerts().
 */
final class MinimumStaffingConstraint implements GenerationConstraint
{
    public function check(GenerationContext $context): ?ConstraintViolation
    {
        return null;
    }
}
