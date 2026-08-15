<?php

namespace App\Services\Planning;

/**
 * Résultat d'une contrainte bloquante en échec : reason est l'un des codes
 * courts de ScheduleAssignment::UNCOVERED_REASONS (RULES.md §2 et §26).
 */
final class ConstraintViolation
{
    public function __construct(
        public readonly string $reason,
        public readonly string $message,
    ) {}
}
