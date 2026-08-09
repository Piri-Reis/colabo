<?php

use App\Models\Role;
use App\Models\User;

function makeUserWithRole(string $slug): User
{
    $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);

    return User::factory()->create()->assignRole($role);
}

it('allows an administrateur to manage any user', function () {
    $admin = makeUserWithRole(Role::ADMINISTRATEUR);
    $other = makeUserWithRole(Role::EMPLOYE);

    expect($admin->can('viewAny', User::class))->toBeTrue()
        ->and($admin->can('create', User::class))->toBeTrue()
        ->and($admin->can('view', $other))->toBeTrue()
        ->and($admin->can('update', $other))->toBeTrue()
        ->and($admin->can('delete', $other))->toBeTrue();
});

it('prevents an administrateur from deleting themselves', function () {
    $admin = makeUserWithRole(Role::ADMINISTRATEUR);

    expect($admin->can('delete', $admin))->toBeFalse();
});

it('prevents a responsable_laboratoire from managing other users', function () {
    $responsable = makeUserWithRole(Role::RESPONSABLE_LABORATOIRE);
    $other = makeUserWithRole(Role::EMPLOYE);

    expect($responsable->can('viewAny', User::class))->toBeFalse()
        ->and($responsable->can('create', User::class))->toBeFalse()
        ->and($responsable->can('view', $other))->toBeFalse()
        ->and($responsable->can('update', $other))->toBeFalse()
        ->and($responsable->can('delete', $other))->toBeFalse();
});

it('prevents an employe from managing other users', function () {
    $employe = makeUserWithRole(Role::EMPLOYE);
    $other = makeUserWithRole(Role::ADMINISTRATEUR);

    expect($employe->can('viewAny', User::class))->toBeFalse()
        ->and($employe->can('view', $other))->toBeFalse()
        ->and($employe->can('update', $other))->toBeFalse()
        ->and($employe->can('delete', $other))->toBeFalse();
});

it('always allows a user to view and update their own profile', function () {
    $employe = makeUserWithRole(Role::EMPLOYE);

    expect($employe->can('view', $employe))->toBeTrue()
        ->and($employe->can('update', $employe))->toBeTrue();
});

it('denies authorization to a user without any role', function () {
    $user = User::factory()->create();
    $other = makeUserWithRole(Role::EMPLOYE);

    expect($user->can('viewAny', User::class))->toBeFalse()
        ->and($user->can('view', $other))->toBeFalse();
});
