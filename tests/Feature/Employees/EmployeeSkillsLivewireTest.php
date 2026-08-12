<?php

use App\Livewire\Employees\Skills;
use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Role;
use App\Models\Skill;
use App\Models\User;
use Livewire\Livewire;

function skillsLwAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function skillsLwResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

it('adds a skill to an employee as administrateur', function () {
    $employee = Employee::factory()->create();
    $skill = Skill::factory()->create();

    Livewire::actingAs(skillsLwAdmin())
        ->test(Skills::class, ['employee' => $employee])
        ->set('skill_id', $skill->id)
        ->set('level', 3)
        ->call('addSkill')
        ->assertHasNoErrors();

    expect($employee->skills()->where('skill_id', $skill->id)->exists())->toBeTrue();
});

it('rejects assigning the same skill twice to an employee', function () {
    $employee = Employee::factory()->create();
    $skill = Skill::factory()->create();
    $employee->skills()->attach($skill->id);

    Livewire::actingAs(skillsLwAdmin())
        ->test(Skills::class, ['employee' => $employee])
        ->set('skill_id', $skill->id)
        ->call('addSkill')
        ->assertHasErrors(['skill_id']);
});

it('removes a skill from an employee', function () {
    $employee = Employee::factory()->create();
    $skill = Skill::factory()->create();
    $employee->skills()->attach($skill->id);

    Livewire::actingAs(skillsLwAdmin())
        ->test(Skills::class, ['employee' => $employee])
        ->call('removeSkill', $skill->id);

    expect($employee->skills()->count())->toBe(0);
});

it('rule 9 — forbids a responsable_laboratoire from assigning a skill to an employee of another laboratory, even via a direct Livewire call', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = skillsLwResponsableFor($ownLab);
    $employeeInOtherLab = Employee::factory()->create(['laboratory_id' => $otherLab->id]);
    $skill = Skill::factory()->create();

    Livewire::actingAs($responsable)
        ->test(Skills::class, ['employee' => $employeeInOtherLab])
        ->set('skill_id', $skill->id)
        ->call('addSkill')
        ->assertForbidden();
});

it('allows a responsable_laboratoire to assign a skill to an employee of their own laboratory', function () {
    $lab = Laboratory::factory()->create();
    $responsable = skillsLwResponsableFor($lab);
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $skill = Skill::factory()->create();

    Livewire::actingAs($responsable)
        ->test(Skills::class, ['employee' => $employee])
        ->set('skill_id', $skill->id)
        ->call('addSkill')
        ->assertHasNoErrors();

    expect($employee->skills()->where('skill_id', $skill->id)->exists())->toBeTrue();
});
