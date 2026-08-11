<?php

use App\Livewire\Profiles\Index;
use App\Models\Profile;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

function profileLivewireAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function profileLivewireEmploye(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);

    return User::factory()->create()->assignRole($role);
}

it('lists profiles to an administrateur', function () {
    Profile::factory()->count(2)->create();

    Livewire::actingAs(profileLivewireAdmin())
        ->test(Index::class)
        ->assertOk()
        ->assertViewHas('profiles', fn ($profiles) => $profiles->count() === 2);
});

it('forbids an employe from viewing the profiles index', function () {
    Livewire::actingAs(profileLivewireEmploye())
        ->test(Index::class)
        ->assertForbidden();
});

it('adds a profile through the Livewire index', function () {
    Livewire::actingAs(profileLivewireAdmin())
        ->test(Index::class)
        ->set('name', 'Superviseur')
        ->set('slug', 'superviseur')
        ->call('addProfile')
        ->assertHasNoErrors();

    expect(Profile::query()->where('slug', 'superviseur')->exists())->toBeTrue();
});

it('rejects a duplicate profile slug', function () {
    Profile::factory()->create(['slug' => 'duplicate']);

    Livewire::actingAs(profileLivewireAdmin())
        ->test(Index::class)
        ->set('name', 'Autre')
        ->set('slug', 'duplicate')
        ->call('addProfile')
        ->assertHasErrors(['slug']);
});

it('toggles a profile active state', function () {
    $profile = Profile::factory()->create(['active' => true]);

    Livewire::actingAs(profileLivewireAdmin())
        ->test(Index::class)
        ->call('toggleActive', $profile->id);

    expect($profile->fresh()->active)->toBeFalse();
});
