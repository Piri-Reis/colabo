<?php

namespace App\Livewire\Forms;

use App\Models\Employee;
use Illuminate\Validation\Rule;
use Livewire\Form;

class EmployeeForm extends Form
{
    public ?Employee $employee = null;

    public ?int $laboratory_id = null;

    public ?int $profile_id = null;

    public string $employee_number = '';

    public string $first_name = '';

    public string $last_name = '';

    public ?string $email = null;

    public ?string $phone = null;

    public ?string $address = null;

    public ?string $postal_code = null;

    public ?string $city = null;

    public string $hire_date = '';

    public ?int $contract_hours_week = null;

    public string $employment_type = Employee::CDI;

    public bool $active = true;

    public function setEmployee(Employee $employee): void
    {
        $this->employee = $employee;
        $this->laboratory_id = $employee->laboratory_id;
        $this->profile_id = $employee->profile_id;
        $this->employee_number = $employee->employee_number;
        $this->first_name = $employee->first_name;
        $this->last_name = $employee->last_name;
        $this->email = $employee->email;
        $this->phone = $employee->phone;
        $this->address = $employee->address;
        $this->postal_code = $employee->postal_code;
        $this->city = $employee->city;
        $this->hire_date = $employee->hire_date->format('Y-m-d');
        $this->contract_hours_week = $employee->contract_hours_week;
        $this->employment_type = $employee->employment_type;
        $this->active = $employee->active;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'laboratory_id' => ['required', 'exists:laboratories,id'],
            'profile_id' => ['required', 'exists:profiles,id'],
            'employee_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('employees', 'employee_number')->ignore($this->employee?->id),
            ],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:255'],
            'hire_date' => ['required', 'date'],
            'contract_hours_week' => ['required', 'integer', 'min:1', 'max:60'],
            'employment_type' => ['required', Rule::in(Employee::EMPLOYMENT_TYPES)],
            'active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function employeeData(): array
    {
        return [
            'laboratory_id' => $this->laboratory_id,
            'profile_id' => $this->profile_id,
            'employee_number' => $this->employee_number,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'postal_code' => $this->postal_code,
            'city' => $this->city,
            'hire_date' => $this->hire_date,
            'contract_hours_week' => $this->contract_hours_week,
            'employment_type' => $this->employment_type,
            'active' => $this->active,
        ];
    }
}
