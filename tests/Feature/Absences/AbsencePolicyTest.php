<?php

use App\Models\Absence;
use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Role;
use App\Models\User;

function absencePolicyUserWithRole(?string $slug): User
{
    $user = User::factory()->create();

    if ($slug === null) {
        return $user;
    }

    $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);

    return $user->assignRole($role);
}

it('allows an administrateur to manage any absence', function () {
    $admin = absencePolicyUserWithRole(Role::ADMINISTRATEUR);
    $absence = Absence::factory()->create();

    expect($admin->can('viewAny', Absence::class))->toBeTrue()
        ->and($admin->can('create', Absence::class))->toBeTrue()
        ->and($admin->can('view', $absence))->toBeTrue()
        ->and($admin->can('update', $absence))->toBeTrue();
});

it('allows a responsable_laboratoire to manage absences of their own laboratory only', function () {
    $lab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();

    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $responsable = User::factory()->create()->assignRole($role);
    Employee::factory()->create(['user_id' => $responsable->id, 'laboratory_id' => $lab->id]);
    $responsable = $responsable->fresh();

    $ownAbsence = Absence::factory()->create(['employee_id' => Employee::factory()->create(['laboratory_id' => $lab->id])->id]);
    $otherAbsence = Absence::factory()->create(['employee_id' => Employee::factory()->create(['laboratory_id' => $otherLab->id])->id]);

    expect($responsable->can('viewAny', Absence::class))->toBeTrue()
        ->and($responsable->can('create', Absence::class))->toBeTrue()
        ->and($responsable->can('view', $ownAbsence))->toBeTrue()
        ->and($responsable->can('update', $ownAbsence))->toBeTrue()
        ->and($responsable->can('view', $otherAbsence))->toBeFalse()
        ->and($responsable->can('update', $otherAbsence))->toBeFalse();
});

it('restricts an employe to viewing their own absences only', function () {
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);
    $employeUser = User::factory()->create()->assignRole($role);
    $employee = Employee::factory()->create(['user_id' => $employeUser->id]);
    $employeUser = $employeUser->fresh();

    $ownAbsence = Absence::factory()->create(['employee_id' => $employee->id]);
    $otherAbsence = Absence::factory()->create();

    expect($employeUser->can('viewAny', Absence::class))->toBeFalse()
        ->and($employeUser->can('create', Absence::class))->toBeFalse()
        ->and($employeUser->can('view', $ownAbsence))->toBeTrue()
        ->and($employeUser->can('view', $otherAbsence))->toBeFalse()
        ->and($employeUser->can('update', $ownAbsence))->toBeFalse();
});

it('denies a user without any role', function () {
    $user = absencePolicyUserWithRole(null);
    $absence = Absence::factory()->create();

    expect($user->can('viewAny', Absence::class))->toBeFalse()
        ->and($user->can('view', $absence))->toBeFalse();
});
