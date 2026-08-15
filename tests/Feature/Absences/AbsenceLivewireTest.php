<?php

use App\Livewire\Absences\Index;
use App\Models\Absence;
use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\LaboratoryOpeningHour;
use App\Models\Position;
use App\Models\PositionSchedule;
use App\Models\Profile;
use App\Models\Role;
use App\Models\Rotation;
use App\Models\RotationAssignment;
use App\Models\RotationWeek;
use App\Models\ScheduleAssignment;
use App\Models\User;
use App\Services\PlanningService;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

function absenceLwAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function absenceLwResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

function absenceLwEmploye(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);

    return User::factory()->create()->assignRole($role);
}

it('forbids an employe from viewing the absences index', function () {
    Livewire::actingAs(absenceLwEmploye())
        ->test(Index::class)
        ->assertForbidden();
});

it('lists absences to an administrateur across laboratories', function () {
    Absence::factory()->count(2)->create();

    Livewire::actingAs(absenceLwAdmin())
        ->test(Index::class)
        ->assertOk()
        ->assertViewHas('absences', fn ($absences) => $absences->count() === 2);
});

it('creates an absence as administrateur, defaulting to the valide status', function () {
    $employee = Employee::factory()->create();

    Livewire::actingAs(absenceLwAdmin())
        ->test(Index::class)
        ->set('employee_id', $employee->id)
        ->set('type', Absence::TYPE_CONGE)
        ->set('start_datetime', '2026-09-01T09:00')
        ->set('end_datetime', '2026-09-05T18:00')
        ->call('addAbsence')
        ->assertHasNoErrors();

    $absence = Absence::query()->where('employee_id', $employee->id)->first();

    expect($absence)->not->toBeNull()
        ->and($absence->status)->toBe(Absence::STATUS_VALIDE);
});

it('rejects an end_datetime before the start_datetime', function () {
    $employee = Employee::factory()->create();

    Livewire::actingAs(absenceLwAdmin())
        ->test(Index::class)
        ->set('employee_id', $employee->id)
        ->set('type', Absence::TYPE_CONGE)
        ->set('start_datetime', '2026-09-05T09:00')
        ->set('end_datetime', '2026-09-01T18:00')
        ->call('addAbsence')
        ->assertHasErrors(['end_datetime']);
});

it('rejects an overlapping absence for the same employee', function () {
    $employee = Employee::factory()->create();
    Absence::factory()->create([
        'employee_id' => $employee->id,
        'start_datetime' => '2026-09-01 00:00:00',
        'end_datetime' => '2026-09-10 00:00:00',
        'status' => Absence::STATUS_VALIDE,
    ]);

    Livewire::actingAs(absenceLwAdmin())
        ->test(Index::class)
        ->set('employee_id', $employee->id)
        ->set('type', Absence::TYPE_MALADIE)
        ->set('start_datetime', '2026-09-05T09:00')
        ->set('end_datetime', '2026-09-15T18:00')
        ->call('addAbsence')
        ->assertHasErrors(['start_datetime']);
});

it('cancels an absence instead of deleting it', function () {
    $absence = Absence::factory()->create(['status' => Absence::STATUS_VALIDE]);

    Livewire::actingAs(absenceLwAdmin())
        ->test(Index::class)
        ->call('cancelAbsence', $absence->id);

    expect($absence->fresh()->status)->toBe(Absence::STATUS_ANNULE)
        ->and(Absence::query()->whereKey($absence->id)->exists())->toBeTrue();
});

it('creating an absence through this screen recalculates the impacted schedule assignment', function () {
    $lab = Laboratory::factory()->create();
    LaboratoryOpeningHour::query()->create([
        'laboratory_id' => $lab->id, 'day_of_week' => 2, 'is_open' => true,
        'opening_time' => '08:00', 'closing_time' => '18:00',
    ]);
    $profile = Profile::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id, 'profile_id' => $profile->id]);
    $position = Position::factory()->create(['laboratory_id' => $lab->id]);
    $position->profiles()->attach($profile->id);
    $positionSchedule = PositionSchedule::factory()->create([
        'position_id' => $position->id, 'day_of_week' => 2, 'start_time' => '08:00', 'end_time' => '12:00',
    ]);
    $rotation = Rotation::factory()->create(['laboratory_id' => $lab->id, 'weeks_count' => 1, 'start_date' => '2026-09-01']);
    $week = RotationWeek::factory()->create(['rotation_id' => $rotation->id, 'week_number' => 1]);
    RotationAssignment::factory()->create([
        'rotation_week_id' => $week->id, 'employee_id' => $employee->id, 'day_of_week' => 2,
        'position_id' => $position->id, 'position_schedule_id' => $positionSchedule->id, 'is_rest_day' => false,
    ]);
    $schedule = app(PlanningService::class)->generate(
        $rotation, Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), absenceLwAdmin()
    );

    Livewire::actingAs(absenceLwAdmin())
        ->test(Index::class)
        ->set('employee_id', $employee->id)
        ->set('type', Absence::TYPE_CONGE)
        ->set('start_datetime', '2026-09-01T00:00')
        ->set('end_datetime', '2026-09-01T23:59')
        ->call('addAbsence')
        ->assertHasNoErrors();

    expect($schedule->assignments->first()->fresh()->status)->toBe(ScheduleAssignment::STATUS_ABSENT);
});

it('rule 9 — forbids a responsable_laboratoire from creating an absence for an employee of another laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = absenceLwResponsableFor($ownLab);
    $employeeInOtherLab = Employee::factory()->create(['laboratory_id' => $otherLab->id]);

    Livewire::actingAs($responsable)
        ->test(Index::class)
        ->set('employee_id', $employeeInOtherLab->id)
        ->set('type', Absence::TYPE_CONGE)
        ->set('start_datetime', '2026-09-01T09:00')
        ->set('end_datetime', '2026-09-05T18:00')
        ->call('addAbsence')
        ->assertForbidden();
});

it('allows a responsable_laboratoire to create an absence for an employee of their own laboratory', function () {
    $lab = Laboratory::factory()->create();
    $responsable = absenceLwResponsableFor($lab);
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);

    Livewire::actingAs($responsable)
        ->test(Index::class)
        ->set('employee_id', $employee->id)
        ->set('type', Absence::TYPE_CONGE)
        ->set('start_datetime', '2026-09-01T09:00')
        ->set('end_datetime', '2026-09-05T18:00')
        ->call('addAbsence')
        ->assertHasNoErrors();

    expect(Absence::query()->where('employee_id', $employee->id)->exists())->toBeTrue();
});

it('only shows absences of the responsable own laboratory in the list, even if another laboratory has absences', function () {
    $lab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = absenceLwResponsableFor($lab);

    Absence::factory()->create(['employee_id' => Employee::factory()->create(['laboratory_id' => $lab->id])->id]);
    Absence::factory()->create(['employee_id' => Employee::factory()->create(['laboratory_id' => $otherLab->id])->id]);

    Livewire::actingAs($responsable)
        ->test(Index::class)
        ->assertViewHas('absences', fn ($absences) => $absences->count() === 1);
});
