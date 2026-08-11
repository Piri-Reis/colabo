<?php

use App\Models\Profile;
use App\Models\Role;
use App\Models\User;

function profileUserWithRole(?string $slug): User
{
    $user = User::factory()->create();

    if ($slug === null) {
        return $user;
    }

    $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);

    return $user->assignRole($role);
}

it('allows an administrateur to manage profiles', function () {
    $admin = profileUserWithRole(Role::ADMINISTRATEUR);
    $profile = Profile::factory()->create();

    expect($admin->can('viewAny', Profile::class))->toBeTrue()
        ->and($admin->can('create', Profile::class))->toBeTrue()
        ->and($admin->can('view', $profile))->toBeTrue()
        ->and($admin->can('update', $profile))->toBeTrue();
});

it('prevents a responsable_laboratoire from managing profiles', function () {
    $responsable = profileUserWithRole(Role::RESPONSABLE_LABORATOIRE);
    $profile = Profile::factory()->create();

    expect($responsable->can('viewAny', Profile::class))->toBeFalse()
        ->and($responsable->can('create', Profile::class))->toBeFalse()
        ->and($responsable->can('update', $profile))->toBeFalse();
});

it('prevents an employe from managing profiles', function () {
    $employe = profileUserWithRole(Role::EMPLOYE);
    $profile = Profile::factory()->create();

    expect($employe->can('viewAny', Profile::class))->toBeFalse()
        ->and($employe->can('update', $profile))->toBeFalse();
});

it('denies a user without any role', function () {
    $user = profileUserWithRole(null);
    $profile = Profile::factory()->create();

    expect($user->can('viewAny', Profile::class))->toBeFalse()
        ->and($user->can('view', $profile))->toBeFalse();
});
