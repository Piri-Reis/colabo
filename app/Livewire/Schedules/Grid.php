<?php

namespace App\Livewire\Schedules;

use App\Models\Position;
use App\Models\PositionSchedule;
use App\Models\Schedule;
use App\Models\ScheduleAssignment;
use App\Services\PlanningService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Grid extends Component
{
    public Schedule $schedule;

    public ?int $editing_assignment_id = null;

    public bool $is_rest_day = false;

    public ?int $position_id = null;

    public ?int $position_schedule_id = null;

    public function mount(Schedule $schedule): void
    {
        $this->schedule = $schedule;
    }

    public function edit(int $assignmentId): void
    {
        $this->authorize('update', $this->schedule);

        $assignment = $this->schedule->assignments()->findOrFail($assignmentId);

        $this->editing_assignment_id = $assignment->id;
        $this->is_rest_day = $assignment->is_rest_day;
        $this->position_id = $assignment->position_id;
        $this->position_schedule_id = $assignment->position_schedule_id;
    }

    public function cancelEdit(): void
    {
        $this->reset(['editing_assignment_id', 'is_rest_day', 'position_id', 'position_schedule_id']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'is_rest_day' => ['boolean'],
            'position_id' => ['nullable', 'exists:positions,id'],
            'position_schedule_id' => ['nullable', 'exists:position_schedules,id'],
        ];
    }

    /**
     * La validation métier fine (contraintes bloquantes de RULES.md §2) est
     * déléguée à PlanningService::setAssignment, qui lève une
     * ValidationException capturée par Livewire comme une erreur de
     * formulaire classique.
     */
    public function save(PlanningService $service): void
    {
        $this->authorize('update', $this->schedule);

        $data = $this->validate();

        $assignment = $this->schedule->assignments()->findOrFail($this->editing_assignment_id);
        $position = $data['position_id'] !== null ? Position::query()->find($data['position_id']) : null;
        $positionSchedule = $data['position_schedule_id'] !== null ? PositionSchedule::query()->find($data['position_schedule_id']) : null;

        $service->setAssignment(
            $assignment,
            (bool) $data['is_rest_day'],
            $position,
            $positionSchedule,
            Auth::user(),
        );

        $this->cancelEdit();
    }

    public function render(): View
    {
        return view('livewire.schedules.grid', [
            'positions' => $this->schedule->laboratory->positions()->where('active', true)->orderBy('name')->get(),
            'schedules' => $this->availableSchedules(),
            'assignments' => $this->assignments(),
        ]);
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
     * @return Collection<int, ScheduleAssignment>
     */
    protected function assignments(): Collection
    {
        return $this->schedule->assignments()
            ->with(['employee', 'position', 'positionSchedule'])
            ->orderBy('date')
            ->orderBy('employee_id')
            ->get();
    }
}
