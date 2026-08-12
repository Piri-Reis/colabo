<?php

namespace App\Livewire\Employees;

use App\Models\Employee;
use App\Models\Skill;
use App\Services\EmployeeService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Skills extends Component
{
    public Employee $employee;

    public ?int $skill_id = null;

    public ?int $level = null;

    public ?string $valid_from = null;

    public ?string $valid_until = null;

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
            'skill_id' => [
                'required',
                Rule::exists('skills', 'id'),
                Rule::unique('employee_skill', 'skill_id')->where('employee_id', $this->employee->id),
            ],
            'level' => ['nullable', 'integer', 'min:1'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
        ];
    }

    public function addSkill(EmployeeService $service): void
    {
        $this->authorize('update', $this->employee);

        $data = $this->validate();

        $skill = Skill::query()->findOrFail($data['skill_id']);

        $service->assignSkill($this->employee, $skill, $data, Auth::user());

        $this->reset(['skill_id', 'level', 'valid_from', 'valid_until']);
    }

    public function removeSkill(int $skillId, EmployeeService $service): void
    {
        $this->authorize('update', $this->employee);

        $skill = Skill::query()->findOrFail($skillId);

        $service->removeSkill($this->employee, $skill, Auth::user());
    }

    public function render(): View
    {
        return view('livewire.employees.skills', [
            'attachedSkills' => $this->employee->skills()->orderBy('name')->get(),
            'availableSkills' => $this->availableSkills(),
        ]);
    }

    protected function availableSkills(): Collection
    {
        return Skill::query()
            ->where('active', true)
            ->whereNotIn('id', $this->employee->skills()->pluck('skills.id'))
            ->orderBy('name')
            ->get();
    }
}
