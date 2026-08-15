<?php

namespace App\Policies;

use App\Models\Rotation;
use App\Models\User;

class RotationPolicy
{
    /**
     * Un employé simple n'a aucun accès à la gestion des rotations : il
     * consulte uniquement ses propres cases via sa fiche employé (décision
     * K5), pas la liste/gestion des cycles.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdministrateur() || $user->isResponsableLaboratoire();
    }

    public function view(User $user, Rotation $rotation): bool
    {
        if ($user->isAdministrateur()) {
            return true;
        }

        return $user->isResponsableLaboratoire()
            && $user->employee?->laboratory_id === $rotation->laboratory_id;
    }

    public function create(User $user): bool
    {
        return $user->isAdministrateur() || $user->isResponsableLaboratoire();
    }

    public function update(User $user, Rotation $rotation): bool
    {
        if ($user->isAdministrateur()) {
            return true;
        }

        return $user->isResponsableLaboratoire()
            && $user->employee?->laboratory_id === $rotation->laboratory_id;
    }
}
