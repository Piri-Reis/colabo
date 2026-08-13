<?php

use App\Livewire\Positions\Form;
use App\Livewire\Positions\Index;
use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Position;
use App\Models\Profile;
use App\Models\Role;
use App\Models\Skill;
use App\Models\User;
use Livewire\Livewire;

function positionLwAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function positionLwResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

function positionLwEmploye(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);

    return User::factory()->create()->assignRole($role);
}

it('forbids an employe from viewing the positions index', function () {
    Livewire::actingAs(positionLwEmploye())
        ->test(Index::class)
        ->assertForbidden();
});

it('lists positions to an administrateur across laboratories', function () {
    Position::factory()->count(2)->create();

    Livewire::actingAs(positionLwAdmin())
        ->test(Index::class)
        ->assertOk()
        ->assertViewHas('positions', fn ($positions) => $positions->count() === 2);
});

it('only shows the positions of the responsable own laboratory', function () {
    $lab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = positionLwResponsableFor($lab);

    Position::factory()->create(['laboratory_id' => $lab->id]);
    Position::factory()->create(['laboratory_id' => $otherLab->id]);

    Livewire::actingAs($responsable)
        ->test(Index::class)
        ->assertViewHas('positions', fn ($positions) => $positions->count() === 1);
});

it('creates a position with profiles and skills as administrateur', function () {
    $lab = Laboratory::factory()->create();
    $profile = Profile::factory()->create();
    $skill = Skill::factory()->create();

    Livewire::actingAs(positionLwAdmin())
        ->test(Form::class)
        ->set('form.laboratory_id', $lab->id)
        ->set('form.name', 'Accueil matin')
        ->set('form.code', 'ACC-M')
        ->set('form.profile_ids', [$profile->id])
        ->set('form.skill_ids', [$skill->id])
        ->set('form.skill_required_levels.'.$skill->id, 2)
        ->call('save')
        ->assertHasNoErrors();

    $position = Position::query()->where('code', 'ACC-M')->first();

    expect($position)->not->toBeNull()
        ->and($position->profiles()->where('profiles.id', $profile->id)->exists())->toBeTrue()
        ->and($position->skills()->first()->pivot->required_level)->toBe(2);
});

it('rejects a duplicate position code within the same laboratory', function () {
    $lab = Laboratory::factory()->create();
    Position::factory()->create(['laboratory_id' => $lab->id, 'code' => 'ACC']);

    Livewire::actingAs(positionLwAdmin())
        ->test(Form::class)
        ->set('form.laboratory_id', $lab->id)
        ->set('form.name', 'Accueil')
        ->set('form.code', 'ACC')
        ->call('save')
        ->assertHasErrors(['form.code']);
});

it('allows the same position code in a different laboratory', function () {
    $labA = Laboratory::factory()->create();
    $labB = Laboratory::factory()->create();
    Position::factory()->create(['laboratory_id' => $labA->id, 'code' => 'ACC']);

    Livewire::actingAs(positionLwAdmin())
        ->test(Form::class)
        ->set('form.laboratory_id', $labB->id)
        ->set('form.name', 'Accueil')
        ->set('form.code', 'ACC')
        ->call('save')
        ->assertHasNoErrors();
});

it('rule 8 — pins the laboratory to the responsable own laboratory even if the form is tampered with', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = positionLwResponsableFor($ownLab);

    Livewire::actingAs($responsable)
        ->test(Form::class)
        ->set('form.laboratory_id', $otherLab->id) // tentative de contournement
        ->set('form.name', 'Accueil')
        ->set('form.code', 'ACC')
        ->call('save')
        ->assertRedirect();

    $position = Position::query()->where('code', 'ACC')->firstOrFail();
    expect($position->laboratory_id)->toBe($ownLab->id);
});

it('rule 9 — forbids a responsable_laboratoire from opening the edit form of a position from another laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = positionLwResponsableFor($ownLab);
    $position = Position::factory()->create(['laboratory_id' => $otherLab->id]);

    Livewire::actingAs($responsable)
        ->test(Form::class, ['position' => $position])
        ->assertForbidden();
});

it('forbids an employe from opening the position creation form', function () {
    Livewire::actingAs(positionLwEmploye())
        ->test(Form::class)
        ->assertForbidden();
});
