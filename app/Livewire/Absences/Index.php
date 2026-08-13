<?php

namespace App\Livewire\Absences;

use App\Models\Absence;
use App\Models\Employee;
use App\Models\Laboratory;
use App\Services\AbsenceService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Index extends Component
{
    use WithPagination;

    public ?int $laboratoryFilter = null;

    public ?int $employeeFilter = null;

    public ?string $typeFilter = null;

    public ?string $statusFilter = null;

    public ?string $periodFrom = null;

    public ?string $periodTo = null;

    public ?int $employee_id = null;

    public string $type = '';

    public string $start_datetime = '';

    public string $end_datetime = '';

    public ?string $comment = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Absence::class);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'employee_id' => ['required', Rule::exists('employees', 'id')],
            'type' => ['required', Rule::in(Absence::TYPES)],
            'start_datetime' => ['required', 'date'],
            'end_datetime' => ['required', 'date', 'after:start_datetime'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function addAbsence(AbsenceService $service): void
    {
        $this->authorize('create', Absence::class);

        $data = $this->validate();

        $employee = Employee::query()->findOrFail($data['employee_id']);
        unset($data['employee_id']);

        $service->create($employee, $data, Auth::user());

        $this->reset(['employee_id', 'type', 'start_datetime', 'end_datetime', 'comment']);
    }

    public function cancelAbsence(int $absenceId, AbsenceService $service): void
    {
        $absence = Absence::query()->findOrFail($absenceId);

        $this->authorize('update', $absence);

        $service->cancel($absence, Auth::user());
    }

    public function render(): View
    {
        $user = Auth::user();

        return view('livewire.absences.index', [
            'absences' => $this->absences(),
            'laboratories' => Laboratory::query()->orderBy('name')->get(),
            'employees' => $this->manageableEmployees(),
            'isAdministrateur' => $user->isAdministrateur(),
        ]);
    }

    protected function absences(): LengthAwarePaginator
    {
        $user = Auth::user();

        $query = Absence::query()->with(['employee.laboratory'])->orderByDesc('start_datetime');

        if ($user->isAdministrateur()) {
            if ($this->laboratoryFilter !== null) {
                $query->whereHas('employee', fn ($q) => $q->where('laboratory_id', $this->laboratoryFilter));
            }
        } else {
            // Défense en profondeur : même si viewAny est passé, un non-admin
            // ne voit jamais que les congés des employés de SON laboratoire.
            $query->whereHas('employee', fn ($q) => $q->where('laboratory_id', $user->employee?->laboratory_id ?? 0));
        }

        if ($this->employeeFilter !== null) {
            $query->where('employee_id', $this->employeeFilter);
        }

        if ($this->typeFilter !== null && $this->typeFilter !== '') {
            $query->where('type', $this->typeFilter);
        }

        if ($this->statusFilter !== null && $this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->periodFrom !== null && $this->periodFrom !== '') {
            $query->where('end_datetime', '>=', $this->periodFrom);
        }

        if ($this->periodTo !== null && $this->periodTo !== '') {
            $query->where('start_datetime', '<=', $this->periodTo);
        }

        return $query->paginate(15);
    }

    /**
     * @return Collection<int, Employee>
     */
    protected function manageableEmployees(): Collection
    {
        $user = Auth::user();

        $query = Employee::query()->orderBy('last_name');

        if (! $user->isAdministrateur()) {
            $query->where('laboratory_id', $user->employee?->laboratory_id ?? 0);
        }

        return $query->get();
    }
}
