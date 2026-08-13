<?php

namespace App\Policies;

use App\Models\Absence;
use App\Models\User;

class AbsencePolicy
{
    /**
     * Accès à la liste globale des congés/absences (tous employés).
     * Un employé simple n'y accède pas : il consulte les siens uniquement
     * via la fiche employé (EmployeePolicy::view).
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdministrateur() || $user->isResponsableLaboratoire();
    }

    public function view(User $user, Absence $absence): bool
    {
        if ($user->isAdministrateur()) {
            return true;
        }

        if ($user->isResponsableLaboratoire()) {
            return $user->employee?->laboratory_id === $absence->employee->laboratory_id;
        }

        if ($user->isEmploye()) {
            return $user->employee?->id === $absence->employee_id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdministrateur() || $user->isResponsableLaboratoire();
    }

    public function update(User $user, Absence $absence): bool
    {
        if ($user->isAdministrateur()) {
            return true;
        }

        if ($user->isResponsableLaboratoire()) {
            return $user->employee?->laboratory_id === $absence->employee->laboratory_id;
        }

        return false;
    }
}
