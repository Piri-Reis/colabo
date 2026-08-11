<?php

namespace App\Livewire\Employees;

use App\Livewire\Forms\EmployeeForm;
use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Profile;
use App\Services\EmployeeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Form extends Component
{
    public EmployeeForm $form;

    public ?Employee $employee = null;

    public function mount(?Employee $employee = null): void
    {
        $this->employee = $employee;

        $this->authorize($employee !== null ? 'update' : 'create', $employee ?? Employee::class);

        if ($employee !== null) {
            $this->form->setEmployee($employee);

            return;
        }

        $actor = Auth::user();

        if (! $actor->isAdministrateur() && $actor->employee !== null) {
            $this->form->laboratory_id = $actor->employee->laboratory_id;
        }
    }

    public function save(EmployeeService $service): void
    {
        $this->authorize($this->employee !== null ? 'update' : 'create', $this->employee ?? Employee::class);

        $this->form->validate();

        $actor = Auth::user();

        if ($this->employee !== null) {
            $service->update($this->employee, $this->form->employeeData(), $actor);
        } else {
            $this->employee = $service->create($this->form->employeeData(), $actor);
        }

        $this->redirect(route('employees.show', $this->employee), navigate: true);
    }

    public function render(): View
    {
        return view('livewire.employees.form', [
            'laboratories' => Laboratory::query()->orderBy('name')->get(),
            'profiles' => Profile::query()->where('active', true)->orderBy('name')->get(),
            'canChooseLaboratory' => Auth::user()->isAdministrateur(),
        ]);
    }
}
