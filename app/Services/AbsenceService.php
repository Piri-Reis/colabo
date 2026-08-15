<?php

namespace App\Services;

use App\Models\Absence;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Applique le scoping par laboratoire indépendamment des Policies, à
 * l'identique de EmployeeService (règle 7) : ces garanties ne doivent
 * jamais reposer uniquement sur l'autorisation Livewire.
 */
class AbsenceService
{
    public function __construct(
        protected PlanningService $planningService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Employee $employee, array $data, User $actor): Absence
    {
        $this->assertCanManage($employee, $actor);
        $this->assertNoOverlap($employee, $data['start_datetime'], $data['end_datetime']);

        return DB::transaction(function () use ($employee, $data, $actor) {
            $absence = $employee->absences()->create($data + ['status' => Absence::STATUS_VALIDE]);

            // Le recalcul fait partie de la même transaction que la création
            // (décision K2, Phase 9) : un congé ne doit jamais être enregistré
            // si l'impact sur le planning n'a pas pu être calculé — un congé
            // valide avec un planning obsolète serait un échec silencieux
            // (RULES.md règle 20).
            $this->planningService->recalculateForAbsence($absence, $actor);

            return $absence;
        });
    }

    /**
     * Annule un congé/une absence. Aucune suppression physique : le
     * statut "annulé" conserve l'enregistrement (CLAUDE.md règle 16).
     */
    public function cancel(Absence $absence, User $actor): Absence
    {
        $this->assertCanManage($absence->employee, $actor);

        return DB::transaction(function () use ($absence, $actor) {
            $absence->update(['status' => Absence::STATUS_ANNULE]);

            // Restaure les cases devenues valides (décision K2, même
            // raisonnement atomique qu'à la création).
            $this->planningService->recalculateForAbsence($absence, $actor);

            return $absence;
        });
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
