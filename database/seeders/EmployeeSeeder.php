<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Profile;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    /**
     * Seed a realistic demo set of employees across the active laboratories.
     */
    public function run(): void
    {
        $central = Laboratory::query()->where('code', 'LAB-CENTRAL')->firstOrFail();
        $nord = Laboratory::query()->where('code', 'LAB-NORD')->firstOrFail();

        $technicien = Profile::query()->where('slug', Profile::TECHNICIEN)->firstOrFail();
        $secretaire = Profile::query()->where('slug', Profile::SECRETAIRE)->firstOrFail();

        $employees = [
            [
                'employee_number' => 'EMP-0001',
                'laboratory_id' => $central->id,
                'profile_id' => $technicien->id,
                'first_name' => 'Julie',
                'last_name' => 'Bernard',
                'email' => 'julie.bernard@labo-central.example',
                'phone' => '0472000001',
                'hire_date' => '2021-03-01',
                'contract_hours_week' => 35,
                'employment_type' => Employee::CDI,
                'active' => true,
            ],
            [
                'employee_number' => 'EMP-0002',
                'laboratory_id' => $central->id,
                'profile_id' => $technicien->id,
                'first_name' => 'Karim',
                'last_name' => 'Haddad',
                'email' => 'karim.haddad@labo-central.example',
                'phone' => '0472000002',
                'hire_date' => '2022-09-15',
                'contract_hours_week' => 35,
                'employment_type' => Employee::CDI,
                'active' => true,
            ],
            [
                'employee_number' => 'EMP-0003',
                'laboratory_id' => $central->id,
                'profile_id' => $secretaire->id,
                'first_name' => 'Sophie',
                'last_name' => 'Lambert',
                'email' => 'sophie.lambert@labo-central.example',
                'phone' => '0472000003',
                'hire_date' => '2023-01-10',
                'contract_hours_week' => 30,
                'employment_type' => Employee::TEMPS_PARTIEL,
                'active' => true,
            ],
            [
                'employee_number' => 'EMP-0004',
                'laboratory_id' => $nord->id,
                'profile_id' => $technicien->id,
                'first_name' => 'Thomas',
                'last_name' => 'Girard',
                'email' => 'thomas.girard@labo-nord.example',
                'phone' => null,
                'hire_date' => '2020-06-01',
                'contract_hours_week' => 39,
                'employment_type' => Employee::CDI,
                'active' => true,
            ],
            [
                'employee_number' => 'EMP-0005',
                'laboratory_id' => $nord->id,
                'profile_id' => $secretaire->id,
                'first_name' => 'Nadia',
                'last_name' => 'Morel',
                'email' => 'nadia.morel@labo-nord.example',
                'phone' => null,
                'hire_date' => '2024-04-22',
                'contract_hours_week' => 35,
                'employment_type' => Employee::CDD,
                'active' => true,
            ],
            [
                'employee_number' => 'EMP-0006',
                'laboratory_id' => $central->id,
                'profile_id' => $technicien->id,
                'first_name' => 'Paul',
                'last_name' => 'Renard',
                'email' => 'paul.renard@labo-central.example',
                'phone' => null,
                'hire_date' => '2019-11-05',
                'contract_hours_week' => 35,
                'employment_type' => Employee::CDI,
                'active' => false,
            ],
        ];

        foreach ($employees as $employee) {
            Employee::query()->updateOrCreate(
                ['employee_number' => $employee['employee_number']],
                $employee
            );
        }
    }
}
