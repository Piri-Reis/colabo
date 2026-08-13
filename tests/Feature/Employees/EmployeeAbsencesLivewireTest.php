<?php

use App\Livewire\Employees\Absences;
use App\Models\Absence;
use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

function empAbsenceLwAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function empAbsenceLwResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

it('adds an absence to an employee as administrateur', function () {
    $employee = Employee::factory()->create();

    Livewire::actingAs(empAbsenceLwAdmin())
        ->test(Absences::class, ['employee' => $employee])
        ->set('type', Absence::TYPE_CONGE)
        ->set('start_datetime', '2026-09-01T09:00')
        ->set('end_datetime', '2026-09-05T18:00')
        ->call('addAbsence')
        ->assertHasNoErrors();

    expect($employee->absences()->count())->toBe(1);
});

it('cancels an absence from the employee panel', function () {
    $employee = Employee::factory()->create();
    $absence = Absence::factory()->create(['employee_id' => $employee->id, 'status' => Absence::STATUS_VALIDE]);

    Livewire::actingAs(empAbsenceLwAdmin())
        ->test(Absences::class, ['employee' => $employee])
        ->call('cancelAbsence', $absence->id);

    expect($absence->fresh()->status)->toBe(Absence::STATUS_ANNULE);
});

it('rule 9 — forbids a responsable_laboratoire from adding an absence for an employee of another laboratory, even via a direct Livewire call', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = empAbsenceLwResponsableFor($ownLab);
    $employeeInOtherLab = Employee::factory()->create(['laboratory_id' => $otherLab->id]);

    Livewire::actingAs($responsable)
        ->test(Absences::class, ['employee' => $employeeInOtherLab])
        ->set('type', Absence::TYPE_CONGE)
        ->set('start_datetime', '2026-09-01T09:00')
        ->set('end_datetime', '2026-09-05T18:00')
        ->call('addAbsence')
        ->assertForbidden();
});

it('allows a responsable_laboratoire to add an absence for an employee of their own laboratory', function () {
    $lab = Laboratory::factory()->create();
    $responsable = empAbsenceLwResponsableFor($lab);
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);

    Livewire::actingAs($responsable)
        ->test(Absences::class, ['employee' => $employee])
        ->set('type', Absence::TYPE_CONGE)
        ->set('start_datetime', '2026-09-01T09:00')
        ->set('end_datetime', '2026-09-05T18:00')
        ->call('addAbsence')
        ->assertHasNoErrors();

    expect($employee->absences()->count())->toBe(1);
});

it('lets an employe view their own absences on their employee record', function () {
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);
    $employeUser = User::factory()->create()->assignRole($role);
    $employee = Employee::factory()->create(['user_id' => $employeUser->id]);
    Absence::factory()->create(['employee_id' => $employee->id]);

    Livewire::actingAs($employeUser->fresh())
        ->test(Absences::class, ['employee' => $employee])
        ->assertOk()
        ->assertViewHas('absences', fn ($absences) => $absences->count() === 1);
});

it('forbids an employe from adding their own absence (consultation only)', function () {
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);
    $employeUser = User::factory()->create()->assignRole($role);
    $employee = Employee::factory()->create(['user_id' => $employeUser->id]);

    Livewire::actingAs($employeUser->fresh())
        ->test(Absences::class, ['employee' => $employee])
        ->set('type', Absence::TYPE_CONGE)
        ->set('start_datetime', '2026-09-01T09:00')
        ->set('end_datetime', '2026-09-05T18:00')
        ->call('addAbsence')
        ->assertForbidden();
});
