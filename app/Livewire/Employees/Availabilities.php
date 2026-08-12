<?php

namespace App\Livewire\Employees;

use App\Models\Employee;
use App\Services\EmployeeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Availabilities extends Component
{
    public Employee $employee;

    public string $date = '';

    public ?string $start_time = null;

    public ?string $end_time = null;

    public bool $available = false;

    public ?string $reason = null;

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
            'date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'available' => ['required', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function addAvailability(EmployeeService $service): void
    {
        $this->authorize('update', $this->employee);

        $data = $this->validate();

        $service->addAvailability($this->employee, $data, Auth::user());

        $this->reset(['date', 'start_time', 'end_time', 'reason']);
        $this->available = false;
    }

    public function removeAvailability(int $availabilityId, EmployeeService $service): void
    {
        $this->authorize('update', $this->employee);

        $availability = $this->employee->availabilities()->findOrFail($availabilityId);

        $service->removeAvailability($this->employee, $availability, Auth::user());
    }

    public function render(): View
    {
        return view('livewire.employees.availabilities', [
            'availabilities' => $this->employee->availabilities()->orderByDesc('date')->get(),
        ]);
    }
}
