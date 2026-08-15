<?php

use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\User;

function schedulePolicyUserWithRole(?string $slug): User
{
    $user = User::factory()->create();

    if ($slug === null) {
        return $user;
    }

    $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);

    return $user->assignRole($role);
}

it('allows an administrateur to manage any schedule', function () {
    $admin = schedulePolicyUserWithRole(Role::ADMINISTRATEUR);
    $schedule = Schedule::factory()->create();

    expect($admin->can('viewAny', Schedule::class))->toBeTrue()
        ->and($admin->can('create', Schedule::class))->toBeTrue()
        ->and($admin->can('view', $schedule))->toBeTrue()
        ->and($admin->can('update', $schedule))->toBeTrue()
        ->and($admin->can('validate', $schedule))->toBeTrue()
        ->and($admin->can('lock', $schedule))->toBeTrue();
});

it('allows a responsable_laboratoire to manage schedules of their own laboratory only', function () {
    $lab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();

    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $responsable = User::factory()->create()->assignRole($role);
    Employee::factory()->create(['user_id' => $responsable->id, 'laboratory_id' => $lab->id]);
    $responsable = $responsable->fresh();

    $ownSchedule = Schedule::factory()->create(['laboratory_id' => $lab->id]);
    $otherSchedule = Schedule::factory()->create(['laboratory_id' => $otherLab->id]);

    expect($responsable->can('viewAny', Schedule::class))->toBeTrue()
        ->and($responsable->can('create', Schedule::class))->toBeTrue()
        ->and($responsable->can('view', $ownSchedule))->toBeTrue()
        ->and($responsable->can('update', $ownSchedule))->toBeTrue()
        ->and($responsable->can('view', $otherSchedule))->toBeFalse()
        ->and($responsable->can('update', $otherSchedule))->toBeFalse();
});

it('denies an employe any access to schedule management (K5, à l\'identique des rotations)', function () {
    $employe = schedulePolicyUserWithRole(Role::EMPLOYE);
    $schedule = Schedule::factory()->create();

    expect($employe->can('viewAny', Schedule::class))->toBeFalse()
        ->and($employe->can('create', Schedule::class))->toBeFalse()
        ->and($employe->can('view', $schedule))->toBeFalse()
        ->and($employe->can('update', $schedule))->toBeFalse();
});

it('denies a user without any role', function () {
    $user = schedulePolicyUserWithRole(null);
    $schedule = Schedule::factory()->create();

    expect($user->can('viewAny', Schedule::class))->toBeFalse()
        ->and($user->can('view', $schedule))->toBeFalse();
});
