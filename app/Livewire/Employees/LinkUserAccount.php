<?php

namespace App\Livewire\Employees;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Services\EmployeeService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

class LinkUserAccount extends Component
{
    public Employee $employee;

    public ?int $user_id = null;

    public ?int $role_id = null;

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
            'user_id' => ['required', Rule::exists('users', 'id')],
            'role_id' => ['required', Rule::exists('roles', 'id')],
        ];
    }

    public function link(EmployeeService $service): void
    {
        $this->authorize('linkUserAccount', $this->employee);

        $data = $this->validate();

        $user = User::query()->findOrFail($data['user_id']);
        $role = Role::query()->findOrFail($data['role_id']);

        $service->linkUserAccount($this->employee, $user, $role, Auth::user());

        $this->employee->refresh();
        $this->reset(['user_id', 'role_id']);
    }

    public function unlink(EmployeeService $service): void
    {
        $this->authorize('unlinkUserAccount', $this->employee);

        $service->unlinkUserAccount($this->employee, Auth::user());

        $this->employee->refresh();
    }

    public function render(): View
    {
        return view('livewire.employees.link-user-account', [
            'availableUsers' => $this->availableUsers(),
            'roles' => Role::query()->orderBy('name')->get(),
        ]);
    }

    protected function availableUsers(): Collection
    {
        return User::query()->whereDoesntHave('employee')->orderBy('name')->get();
    }
}
