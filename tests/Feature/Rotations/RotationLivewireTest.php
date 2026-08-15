<?php

use App\Livewire\Rotations\Form;
use App\Livewire\Rotations\Index;
use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Role;
use App\Models\Rotation;
use App\Models\User;
use Livewire\Livewire;

function rotationLwAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function rotationLwResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

function rotationLwEmploye(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);

    return User::factory()->create()->assignRole($role);
}

it('forbids an employe from viewing the rotations index', function () {
    Livewire::actingAs(rotationLwEmploye())
        ->test(Index::class)
        ->assertForbidden();
});

it('lists rotations to an administrateur across laboratories', function () {
    Rotation::factory()->count(2)->create();

    Livewire::actingAs(rotationLwAdmin())
        ->test(Index::class)
        ->assertOk()
        ->assertViewHas('rotations', fn ($rotations) => $rotations->count() === 2);
});

it('only shows the rotations of the responsable own laboratory', function () {
    $lab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = rotationLwResponsableFor($lab);

    Rotation::factory()->create(['laboratory_id' => $lab->id]);
    Rotation::factory()->create(['laboratory_id' => $otherLab->id]);

    Livewire::actingAs($responsable)
        ->test(Index::class)
        ->assertViewHas('rotations', fn ($rotations) => $rotations->count() === 1);
});

it('creates a rotation with automatically generated weeks as administrateur', function () {
    $lab = Laboratory::factory()->create();

    Livewire::actingAs(rotationLwAdmin())
        ->test(Form::class)
        ->set('form.laboratory_id', $lab->id)
        ->set('form.name', 'Cycle standard')
        ->set('form.weeks_count', 3)
        ->set('form.start_date', '2026-09-01')
        ->call('save')
        ->assertHasNoErrors();

    $rotation = Rotation::query()->where('name', 'Cycle standard')->first();

    expect($rotation)->not->toBeNull()
        ->and($rotation->weeks)->toHaveCount(3);
});

it('rejects an invalid weeks_count', function () {
    $lab = Laboratory::factory()->create();

    Livewire::actingAs(rotationLwAdmin())
        ->test(Form::class)
        ->set('form.laboratory_id', $lab->id)
        ->set('form.name', 'Cycle')
        ->set('form.weeks_count', 5)
        ->set('form.start_date', '2026-09-01')
        ->call('save')
        ->assertHasErrors(['form.weeks_count']);
});

it('rule 8 — pins the laboratory to the responsable own laboratory even if the form is tampered with', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = rotationLwResponsableFor($ownLab);

    Livewire::actingAs($responsable)
        ->test(Form::class)
        ->set('form.laboratory_id', $otherLab->id) // tentative de contournement
        ->set('form.name', 'Cycle')
        ->set('form.weeks_count', 2)
        ->set('form.start_date', '2026-09-01')
        ->call('save')
        ->assertRedirect();

    $rotation = Rotation::query()->where('name', 'Cycle')->firstOrFail();
    expect($rotation->laboratory_id)->toBe($ownLab->id);
});

it('rule 9 — forbids a responsable_laboratoire from opening the edit form of a rotation from another laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = rotationLwResponsableFor($ownLab);
    $rotation = Rotation::factory()->create(['laboratory_id' => $otherLab->id]);

    Livewire::actingAs($responsable)
        ->test(Form::class, ['rotation' => $rotation])
        ->assertForbidden();
});

it('forbids an employe from opening the rotation creation form', function () {
    Livewire::actingAs(rotationLwEmploye())
        ->test(Form::class)
        ->assertForbidden();
});

it('does not change weeks_count when editing an existing rotation', function () {
    $lab = Laboratory::factory()->create();
    $rotation = Rotation::factory()->create(['laboratory_id' => $lab->id, 'weeks_count' => 2]);
    $rotation->weeks()->create(['week_number' => 1]);
    $rotation->weeks()->create(['week_number' => 2]);

    Livewire::actingAs(rotationLwAdmin())
        ->test(Form::class, ['rotation' => $rotation])
        ->set('form.weeks_count', 3) // tentative de contournement
        ->set('form.name', 'Nouveau nom')
        ->call('save')
        ->assertHasNoErrors();

    expect($rotation->fresh()->weeks_count)->toBe(2)
        ->and($rotation->fresh()->name)->toBe('Nouveau nom');
});
