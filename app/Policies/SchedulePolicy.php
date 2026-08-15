<?php

namespace App\Policies;

use App\Models\Schedule;
use App\Models\User;

class SchedulePolicy
{
    /**
     * Un employé simple n'a aucun accès à la gestion des plannings, à
     * l'identique de RotationPolicy (décision K5).
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdministrateur() || $user->isResponsableLaboratoire();
    }

    public function view(User $user, Schedule $schedule): bool
    {
        if ($user->isAdministrateur()) {
            return true;
        }

        return $user->isResponsableLaboratoire()
            && $user->employee?->laboratory_id === $schedule->laboratory_id;
    }

    /**
     * Génération d'un nouveau planning (pas de modèle Schedule existant :
     * même logique que RotationPolicy::create()).
     */
    public function create(User $user): bool
    {
        return $user->isAdministrateur() || $user->isResponsableLaboratoire();
    }

    /**
     * Édition manuelle d'une case (décision K6).
     */
    public function update(User $user, Schedule $schedule): bool
    {
        if ($user->isAdministrateur()) {
            return true;
        }

        return $user->isResponsableLaboratoire()
            && $user->employee?->laboratory_id === $schedule->laboratory_id;
    }

    public function validate(User $user, Schedule $schedule): bool
    {
        return $this->update($user, $schedule);
    }

    public function lock(User $user, Schedule $schedule): bool
    {
        return $this->update($user, $schedule);
    }
}
