<?php

namespace App\Livewire\Rotations;

use App\Models\Employee;
use App\Models\Position;
use App\Models\PositionSchedule;
use App\Models\Rotation;
use App\Models\RotationAssignment;
use App\Services\RotationService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Grid extends Component
{
    public Rotation $rotation;

    public ?int $employee_id = null;

    public ?int $rotation_week_id = null;

    public ?int $day_of_week = null;

    public bool $is_rest_day = false;

    public ?int $position_id = null;

    public ?int $position_schedule_id = null;

    public function mount(Rotation $rotation): void
    {
        $this->rotation = $rotation;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'employee_id' => ['required', 'exists:employees,id'],
            'rotation_week_id' => ['required', 'exists:rotation_weeks,id'],
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'is_rest_day' => ['boolean'],
            'position_id' => ['nullable', 'exists:positions,id'],
            'position_schedule_id' => ['nullable', 'exists:position_schedules,id'],
        ];
    }

    /**
     * La validation métier fine (poste/créneau requis pour un jour
     * travaillé, cohérence poste/créneau, compatibilité employé/poste) est
     * déléguée à RotationService::setAssignment, qui lève une
     * ValidationException capturée par Livewire comme une erreur de
     * formulaire classique.
     */
    public function setAssignment(RotationService $service): void
    {
        $this->authorize('update', $this->rotation);

        $data = $this->validate();

        $week = $this->rotation->weeks()->findOrFail($data['rotation_week_id']);
        $employee = Employee::query()->findOrFail($data['employee_id']);
        $position = $data['position_id'] !== null ? Position::query()->find($data['position_id']) : null;
        $schedule = $data['position_schedule_id'] !== null ? PositionSchedule::query()->find($data['position_schedule_id']) : null;

        $service->setAssignment(
            $week,
            $employee,
            (int) $data['day_of_week'],
            (bool) $data['is_rest_day'],
            $position,
            $schedule,
            Auth::user(),
        );

        $this->reset(['employee_id', 'rotation_week_id', 'day_of_week', 'position_id', 'position_schedule_id']);
        $this->is_rest_day = false;
    }

    public function removeAssignment(int $assignmentId, RotationService $service): void
    {
        $this->authorize('update', $this->rotation);

        $assignment = RotationAssignment::query()
            ->whereHas('rotationWeek', fn ($query) => $query->where('rotation_id', $this->rotation->id))
            ->findOrFail($assignmentId);

        $service->removeAssignment($assignment, Auth::user());
    }

    public function render(): View
    {
        return view('livewire.rotations.grid', [
            'employees' => $this->employees(),
            'weeks' => $this->rotation->weeks()->orderBy('week_number')->get(),
            'positions' => $this->rotation->laboratory->positions()->where('active', true)->orderBy('name')->get(),
            'schedules' => $this->availableSchedules(),
            'assignments' => $this->assignments(),
        ]);
    }

    /**
     * @return Collection<int, Employee>
     */
    protected function employees(): Collection
    {
        return Employee::query()
            ->where('laboratory_id', $this->rotation->laboratory_id)
            ->orderBy('last_name')
            ->get();
    }

    /**
     * @return Collection<int, PositionSchedule>
     */
    protected function availableSchedules(): Collection
    {
        if ($this->position_id === null) {
            return new Collection;
        }

        return PositionSchedule::query()
            ->where('position_id', $this->position_id)
            ->where('active', true)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();
    }

    /**
     * @return Collection<int, RotationAssignment>
     */
    protected function assignments(): Collection
    {
        return RotationAssignment::query()
            ->whereHas('rotationWeek', fn ($query) => $query->where('rotation_id', $this->rotation->id))
            ->with(['employee', 'position', 'positionSchedule', 'rotationWeek'])
            ->get();
    }
}
