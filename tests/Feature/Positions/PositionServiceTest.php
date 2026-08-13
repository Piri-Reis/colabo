<?php

use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Position;
use App\Models\Profile;
use App\Models\Role;
use App\Models\Skill;
use App\Models\User;
use App\Services\PositionService;
use Illuminate\Auth\Access\AuthorizationException;

function positionServiceAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function positionServiceResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

it('creates a position with profiles and skills as administrateur', function () {
    $lab = Laboratory::factory()->create();
    $profile = Profile::factory()->create();
    $skill = Skill::factory()->create();

    $position = app(PositionService::class)->create(
        ['laboratory_id' => $lab->id, 'name' => 'Accueil matin', 'code' => 'ACC-M', 'description' => null, 'active' => true],
        [$profile->id],
        [$skill->id => 2],
        positionServiceAdmin(),
    );

    expect($position->profiles()->where('profiles.id', $profile->id)->exists())->toBeTrue()
        ->and($position->skills()->where('skills.id', $skill->id)->first()->pivot->required_level)->toBe(2);
});

it('a responsable_laboratoire creating a position is always pinned to their own laboratory, even if another one is submitted', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = positionServiceResponsableFor($ownLab);

    $position = app(PositionService::class)->create(
        ['laboratory_id' => $otherLab->id, 'name' => 'Accueil', 'code' => 'ACC', 'description' => null, 'active' => true],
        [],
        [],
        $responsable,
    );

    expect($position->laboratory_id)->toBe($ownLab->id)
        ->and($position->laboratory_id)->not->toBe($otherLab->id);
});

it('a responsable_laboratoire without a linked employee cannot create a position', function () {
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $responsable = User::factory()->create()->assignRole($role);
    $laboratory = Laboratory::factory()->create();

    expect(fn () => app(PositionService::class)->create(
        ['laboratory_id' => $laboratory->id, 'name' => 'Accueil', 'code' => 'ACC', 'description' => null, 'active' => true],
        [],
        [],
        $responsable,
    ))->toThrow(AuthorizationException::class);
});

it('forbids a responsable_laboratoire from updating a position of another laboratory, even directly through the service', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = positionServiceResponsableFor($ownLab);
    $position = Position::factory()->create(['laboratory_id' => $otherLab->id]);

    expect(fn () => app(PositionService::class)->update($position, ['name' => 'x', 'code' => $position->code, 'description' => null, 'active' => true], [], [], $responsable))
        ->toThrow(AuthorizationException::class);
});

it('prevents a responsable_laboratoire from moving a position to another laboratory on update', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = positionServiceResponsableFor($ownLab);
    $position = Position::factory()->create(['laboratory_id' => $ownLab->id, 'name' => 'Accueil', 'code' => 'ACC']);

    $updated = app(PositionService::class)->update(
        $position,
        ['laboratory_id' => $otherLab->id, 'name' => 'Accueil', 'code' => 'ACC', 'description' => null, 'active' => true],
        [],
        [],
        $responsable,
    );

    expect($updated->laboratory_id)->toBe($ownLab->id);
});

it('toggles a position active state', function () {
    $position = Position::factory()->create(['active' => true]);

    app(PositionService::class)->toggleActive($position, positionServiceAdmin());

    expect($position->fresh()->active)->toBeFalse();
});

it('adds and toggles a schedule without physical deletion', function () {
    $position = Position::factory()->create();
    $admin = positionServiceAdmin();

    $schedule = app(PositionService::class)->addSchedule($position, [
        'day_of_week' => 1,
        'start_time' => '07:30',
        'end_time' => '12:30',
        'minimum_staff' => 2,
        'maximum_staff' => null,
    ], $admin);

    app(PositionService::class)->toggleScheduleActive($position, $schedule, $admin);

    expect($schedule->fresh()->active)->toBeFalse()
        ->and($position->schedules()->count())->toBe(1);
});

// --- isCompatibleWithEmployee (D8) ---

it('is compatible when the employee shares the laboratory, has the right profile and no skill is required', function () {
    $lab = Laboratory::factory()->create();
    $profile = Profile::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id, 'profile_id' => $profile->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $position->profiles()->attach($profile->id);

    expect(app(PositionService::class)->isCompatibleWithEmployee($position, $employee))->toBeTrue();
});

it('is incompatible when the employee belongs to another laboratory', function () {
    $employee = Employee::factory()->create();
    $position = Position::factory()->create();
    $position->profiles()->attach($employee->profile_id);

    expect(app(PositionService::class)->isCompatibleWithEmployee($position, $employee))->toBeFalse();
});

it('is incompatible when the employee profile is not accepted by the position', function () {
    $lab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $position->profiles()->attach(Profile::factory()->create()->id);

    expect(app(PositionService::class)->isCompatibleWithEmployee($position, $employee))->toBeFalse();
});

it('is incompatible when a required skill is missing entirely', function () {
    $lab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $position->profiles()->attach($employee->profile_id);
    $position->skills()->attach(Skill::factory()->create()->id, ['required_level' => null]);

    expect(app(PositionService::class)->isCompatibleWithEmployee($position, $employee))->toBeFalse();
});

it('is incompatible when the employee has the skill but below the required level', function () {
    $lab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $position->profiles()->attach($employee->profile_id);

    $skill = Skill::factory()->create();
    $employee->skills()->attach($skill->id, ['level' => 1]);
    $position->skills()->attach($skill->id, ['required_level' => 2]);

    expect(app(PositionService::class)->isCompatibleWithEmployee($position, $employee))->toBeFalse();
});

it('is compatible when the employee meets or exceeds the required skill level', function () {
    $lab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $position->profiles()->attach($employee->profile_id);

    $skill = Skill::factory()->create();
    $employee->skills()->attach($skill->id, ['level' => 3]);
    $position->skills()->attach($skill->id, ['required_level' => 2]);

    expect(app(PositionService::class)->isCompatibleWithEmployee($position, $employee))->toBeTrue();
});

it('is compatible when a required skill has no minimum level and the employee simply has it', function () {
    $lab = Laboratory::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $position->profiles()->attach($employee->profile_id);

    $skill = Skill::factory()->create();
    $employee->skills()->attach($skill->id, ['level' => null]);
    $position->skills()->attach($skill->id, ['required_level' => null]);

    expect(app(PositionService::class)->isCompatibleWithEmployee($position, $employee))->toBeTrue();
});
