<?php

use App\Livewire\Skills\Index;
use App\Models\Role;
use App\Models\Skill;
use App\Models\User;
use Livewire\Livewire;

function skillLivewireAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function skillLivewireEmploye(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);

    return User::factory()->create()->assignRole($role);
}

it('lists skills to an administrateur', function () {
    Skill::factory()->count(2)->create();

    Livewire::actingAs(skillLivewireAdmin())
        ->test(Index::class)
        ->assertOk()
        ->assertViewHas('skills', fn ($skills) => $skills->count() === 2);
});

it('forbids an employe from viewing the skills index', function () {
    Livewire::actingAs(skillLivewireEmploye())
        ->test(Index::class)
        ->assertForbidden();
});

it('adds a skill through the Livewire index', function () {
    Livewire::actingAs(skillLivewireAdmin())
        ->test(Index::class)
        ->set('name', 'Analyse spécialisée')
        ->set('slug', 'analyse-specialisee')
        ->call('addSkill')
        ->assertHasNoErrors();

    expect(Skill::query()->where('slug', 'analyse-specialisee')->exists())->toBeTrue();
});

it('rejects a duplicate skill slug', function () {
    Skill::factory()->create(['slug' => 'duplicate']);

    Livewire::actingAs(skillLivewireAdmin())
        ->test(Index::class)
        ->set('name', 'Autre')
        ->set('slug', 'duplicate')
        ->call('addSkill')
        ->assertHasErrors(['slug']);
});

it('toggles a skill active state', function () {
    $skill = Skill::factory()->create(['active' => true]);

    Livewire::actingAs(skillLivewireAdmin())
        ->test(Index::class)
        ->call('toggleActive', $skill->id);

    expect($skill->fresh()->active)->toBeFalse();
});
