<?php

namespace App\Services\Planning\Contracts;

use App\Services\Planning\ConstraintViolation;
use App\Services\Planning\GenerationContext;

interface GenerationConstraint
{
    /**
     * Renvoie une violation si la contrainte n'est pas respectée pour ce
     * contexte, ou null si la ligne peut être affectée au regard de cette
     * seule règle.
     */
    public function check(GenerationContext $context): ?ConstraintViolation;
}
