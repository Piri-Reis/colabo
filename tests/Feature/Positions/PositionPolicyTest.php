<?php

use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;

function positionPolicyUserWithRole(?string $slug): User
{
    $user = User::factory()->create();

    if ($slug === null) {
        return $user;
    }

    $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);

    return $user->assignRole($role);
}

it('allows an administrateur to manage any position', function () {
    $admin = positionPolicyUserWithRole(Role::ADMINISTRATEUR);
    $position = Position::factory()->create();

    expect($admin->can('viewAny', Position::class))->toBeTrue()
        ->and($admin->can('create', Position::class))->toBeTrue()
        ->and($admin->can('view', $position))->toBeTrue()
        ->and($admin->can('update', $position))->toBeTrue();
});

it('allows a responsable_laboratoire to manage positions of their own laboratory only', function () {
    $lab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();

    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $responsable = User::factory()->create()->assignRole($role);
    Employee::factory()->create(['user_id' => $responsable->id, 'laboratory_id' => $lab->id]);
    $responsable = $responsable->fresh();

    $ownPosition = Position::factory()->create(['laboratory_id' => $lab->id]);
    $otherPosition = Position::factory()->create(['laboratory_id' => $otherLab->id]);

    expect($responsable->can('viewAny', Position::class))->toBeTrue()
        ->and($responsable->can('create', Position::class))->toBeTrue()
        ->and($responsable->can('view', $ownPosition))->toBeTrue()
        ->and($responsable->can('update', $ownPosition))->toBeTrue()
        ->and($responsable->can('view', $otherPosition))->toBeFalse()
        ->and($responsable->can('update', $otherPosition))->toBeFalse();
});

it('denies an employe any access to positions (D6/D7)', function () {
    $employe = positionPolicyUserWithRole(Role::EMPLOYE);
    $position = Position::factory()->create();

    expect($employe->can('viewAny', Position::class))->toBeFalse()
        ->and($employe->can('create', Position::class))->toBeFalse()
        ->and($employe->can('view', $position))->toBeFalse()
        ->and($employe->can('update', $position))->toBeFalse();
});

it('denies a user without any role', function () {
    $user = positionPolicyUserWithRole(null);
    $position = Position::factory()->create();

    expect($user->can('viewAny', Position::class))->toBeFalse()
        ->and($user->can('view', $position))->toBeFalse();
});
