<?php

namespace App\Livewire\Employees;

use App\Models\Absence;
use App\Models\Employee;
use App\Services\AbsenceService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Absences extends Component
{
    public Employee $employee;

    public string $type = '';

    public string $start_datetime = '';

    public string $end_datetime = '';

    public ?string $comment = null;

    public function mount(Employee $employee): void
    {
        $this->employee = $employee;
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'type' => ['required', Rule::in(Absence::TYPES)],
            'start_datetime' => ['required', 'date'],
            'end_datetime' => ['required', 'date', 'after:start_datetime'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function addAbsence(AbsenceService $service): void
    {
        $this->authorize('update', $this->employee);

        $data = $this->validate();

        $service->create($this->employee, $data, Auth::user());

        $this->reset(['type', 'start_datetime', 'end_datetime', 'comment']);
    }

    public function cancelAbsence(int $absenceId, AbsenceService $service): void
    {
        $this->authorize('update', $this->employee);

        $absence = $this->employee->absences()->findOrFail($absenceId);

        $service->cancel($absence, Auth::user());
    }

    public function render(): View
    {
        return view('livewire.employees.absences', [
            'absences' => $this->employee->absences()->orderByDesc('start_datetime')->get(),
        ]);
    }
}
