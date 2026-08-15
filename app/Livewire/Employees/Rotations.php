<?php

namespace App\Livewire\Employees;

use App\Models\Employee;
use App\Models\RotationAssignment;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

/**
 * Panneau strictement en lecture seule (décision K5) : un employé consulte
 * ses propres cases de rotation depuis sa fiche, comme il consulte déjà ses
 * congés/disponibilités. La gestion (création/modification des cases) se
 * fait uniquement via l'écran Rotations/Show, réservé admin/responsable.
 */
class Rotations extends Component
{
    public Employee $employee;

    public function mount(Employee $employee): void
    {
        $this->employee = $employee;
    }

    public function render(): View
    {
        return view('livewire.employees.rotations', [
            'assignments' => $this->assignments(),
        ]);
    }

    /**
     * @return Collection<int, RotationAssignment>
     */
    protected function assignments(): Collection
    {
        return $this->employee->rotationAssignments()
            ->whereHas('rotationWeek.rotation', fn ($query) => $query->where('active', true))
            ->with(['position', 'positionSchedule', 'rotationWeek.rotation'])
            ->get()
            ->sortBy([
                fn ($a, $b) => $a->rotationWeek->rotation_id <=> $b->rotationWeek->rotation_id,
                fn ($a, $b) => $a->rotationWeek->week_number <=> $b->rotationWeek->week_number,
                fn ($a, $b) => $a->day_of_week <=> $b->day_of_week,
            ]);
    }
}
