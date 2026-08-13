<?php

namespace App\Policies;

use App\Models\Position;
use App\Models\User;

class PositionPolicy
{
    /**
     * Un employé simple n'a aucun accès à la gestion des postes : SPEC.md
     * ne lui attribue aucune responsabilité sur les postes (D6/D7).
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdministrateur() || $user->isResponsableLaboratoire();
    }

    public function view(User $user, Position $position): bool
    {
        if ($user->isAdministrateur()) {
            return true;
        }

        return $user->isResponsableLaboratoire()
            && $user->employee?->laboratory_id === $position->laboratory_id;
    }

    public function create(User $user): bool
    {
        return $user->isAdministrateur() || $user->isResponsableLaboratoire();
    }

    public function update(User $user, Position $position): bool
    {
        if ($user->isAdministrateur()) {
            return true;
        }

        return $user->isResponsableLaboratoire()
            && $user->employee?->laboratory_id === $position->laboratory_id;
    }
}
