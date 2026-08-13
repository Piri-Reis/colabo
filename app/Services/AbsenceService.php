<?php

namespace App\Services;

use App\Models\Absence;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Applique le scoping par laboratoire indépendamment des Policies, à
 * l'identique de EmployeeService (règle 7) : ces garanties ne doivent
 * jamais reposer uniquement sur l'autorisation Livewire.
 */
class AbsenceService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Employee $employee, array $data, User $actor): Absence
    {
        $this->assertCanManage($employee, $actor);
        $this->assertNoOverlap($employee, $data['start_datetime'], $data['end_datetime']);

        return $employee->absences()->create($data + ['status' => Absence::STATUS_VALIDE]);
    }

    /**
     * Annule un congé/une absence. Aucune suppression physique : le
     * statut "annulé" conserve l'enregistrement (CLAUDE.md règle 16).
     */
    public function cancel(Absence $absence, User $actor): Absence
    {
        $this->assertCanManage($absence->employee, $actor);

        $absence->update(['status' => Absence::STATUS_ANNULE]);

        return $absence;
    }

    protected function assertNoOverlap(Employee $employee, string $start, string $end): void
    {
        $overlaps = $employee->absences()
            ->active()
            ->overlapping($start, $end)
            ->exists();

        if ($overlaps) {
            throw ValidationException::withMessages([
                'start_datetime' => 'Cette période chevauche une absence déjà enregistrée pour cet employé.',
            ]);
        }
    }

    protected function assertCanManage(Employee $employee, User $actor): void
    {
        if ($actor->isAdministrateur()) {
            return;
        }

        if ($actor->isResponsableLaboratoire()
            && $actor->employee !== null
            && $actor->employee->laboratory_id === $employee->laboratory_id) {
            return;
        }

        throw new AuthorizationException("Vous ne pouvez pas gérer les congés d'un employé d'un autre laboratoire.");
    }
}
