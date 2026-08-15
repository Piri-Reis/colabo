<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Position;
use App\Models\PositionSchedule;
use App\Models\Rotation;
use App\Models\RotationAssignment;
use App\Models\RotationWeek;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Construit le modèle de référence d'un cycle de rotation. Ne crée aucune
 * affectation réelle et ne génère aucun planning : ceci reste strictement
 * le gabarit répétitif (CLAUDE.md §9), la génération/le recalcul relèvent
 * du futur moteur (ROADMAP Phase 8).
 */
class RotationService
{
    public function __construct(
        protected PositionService $positionService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Rotation
    {
        $data['laboratory_id'] = $this->resolveLaboratoryIdForCreation($data, $actor);

        $rotation = Rotation::query()->create($data);

        for ($week = 1; $week <= $rotation->weeks_count; $week++) {
            $rotation->weeks()->create(['week_number' => $week]);
        }

        return $rotation;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Rotation $rotation, array $data, User $actor): Rotation
    {
        $this->assertCanManage($rotation, $actor);

        // weeks_count et laboratory_id sont immuables après création (décision
        // K6) : changer la durée du cycle impose de clôturer celui-ci et
        // d'en créer un nouveau (RULES.md « Changement de cycle »).
        unset($data['weeks_count'], $data['laboratory_id']);

        $rotation->update($data);

        return $rotation->refresh();
    }

    public function toggleActive(Rotation $rotation, User $actor): Rotation
    {
        $this->assertCanManage($rotation, $actor);

        $rotation->update(['active' => ! $rotation->active]);

        return $rotation;
    }

    /**
     * Définit la case d'un employé pour un jour donné d'une semaine du
     * cycle : soit un poste + créneau, soit un repos explicite (décision
     * K4). Valide la compatibilité profil/compétences via PositionService
     * (décision K7).
     */
    public function setAssignment(
        RotationWeek $week,
        Employee $employee,
        int $dayOfWeek,
        bool $isRestDay,
        ?Position $position,
        ?PositionSchedule $schedule,
        User $actor
    ): RotationAssignment {
        $rotation = $week->rotation;

        $this->assertCanManage($rotation, $actor);

        if ($employee->laboratory_id !== $rotation->laboratory_id) {
            throw ValidationException::withMessages([
                'employee_id' => "Cet employé n'appartient pas au laboratoire de ce cycle.",
            ]);
        }

        if ($isRestDay) {
            $position = null;
            $schedule = null;
        } else {
            if ($position === null || $schedule === null) {
                throw ValidationException::withMessages([
                    'position_id' => 'Un poste et un créneau sont requis pour un jour travaillé.',
                ]);
            }

            if ($position->laboratory_id !== $rotation->laboratory_id) {
                throw ValidationException::withMessages([
                    'position_id' => "Ce poste n'appartient pas au laboratoire de ce cycle.",
                ]);
            }

            if ($schedule->position_id !== $position->id) {
                throw ValidationException::withMessages([
                    'position_schedule_id' => "Ce créneau n'appartient pas au poste sélectionné.",
                ]);
            }

            if (! $this->positionService->isCompatibleWithEmployee($position, $employee)) {
                throw ValidationException::withMessages([
                    'position_id' => "Cet employé n'est pas compatible avec ce poste (profil ou compétence manquante).",
                ]);
            }
        }

        return RotationAssignment::query()->updateOrCreate(
            [
                'rotation_week_id' => $week->id,
                'employee_id' => $employee->id,
                'day_of_week' => $dayOfWeek,
            ],
            [
                'position_id' => $position?->id,
                'position_schedule_id' => $schedule?->id,
                'is_rest_day' => $isRestDay,
            ]
        );
    }

    public function removeAssignment(RotationAssignment $assignment, User $actor): void
    {
        $this->assertCanManage($assignment->rotationWeek->rotation, $actor);

        $assignment->delete();
    }

    /**
     * Calcule la semaine active du cycle pour une date donnée, par simple
     * arithmétique depuis la date d'ancrage (start_date), avec rebouclage
     * automatique après la dernière semaine du cycle (exigence n°1 et n°6).
     * Pure fonction, testable indépendamment de Livewire (CLAUDE.md §5) —
     * ne crée ni ne lit aucune affectation réelle.
     */
    public function resolveActiveWeekNumber(Rotation $rotation, Carbon $date): int
    {
        $daysElapsed = $rotation->start_date->copy()->startOfDay()
            ->diffInDays($date->copy()->startOfDay(), false);

        $weeksElapsed = (int) floor($daysElapsed / 7);

        $offset = $weeksElapsed % $rotation->weeks_count;

        if ($offset < 0) {
            $offset += $rotation->weeks_count;
        }

        return $offset + 1;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function resolveLaboratoryIdForCreation(array $data, User $actor): int
    {
        if ($actor->isAdministrateur()) {
            return (int) $data['laboratory_id'];
        }

        if ($actor->isResponsableLaboratoire() && $actor->employee !== null) {
            return $actor->employee->laboratory_id;
        }

        throw new AuthorizationException("Vous n'êtes pas autorisé à créer une rotation.");
    }

    protected function assertCanManage(Rotation $rotation, User $actor): void
    {
        if ($actor->isAdministrateur()) {
            return;
        }

        if ($actor->isResponsableLaboratoire()
            && $actor->employee !== null
            && $actor->employee->laboratory_id === $rotation->laboratory_id) {
            return;
        }

        throw new AuthorizationException("Vous ne pouvez pas gérer les rotations d'un autre laboratoire.");
    }
}
