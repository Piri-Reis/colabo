<?php

namespace App\Livewire\Employees;

use App\Models\Employee;
use App\Services\EmployeeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Show extends Component
{
    public Employee $employee;

    public function mount(Employee $employee): void
    {
        $this->authorize('view', $employee);

        $this->employee = $employee;
    }

    public function toggleActive(EmployeeService $service): void
    {
        $this->authorize('update', $this->employee);

        $actor = Auth::user();

        if ($this->employee->active) {
            $service->deactivate($this->employee, $actor);
        } else {
            $service->activate($this->employee, $actor);
        }

        $this->employee->refresh();
    }

    public function render(): View
    {
        return view('livewire.employees.show', [
            'employee' => $this->employee->load(['laboratory', 'profile', 'user.role']),
        ]);
    }
}
