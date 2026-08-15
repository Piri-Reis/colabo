<?php

use App\Livewire\Employees\Absences;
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

function empAbsenceLwAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function empAbsenceLwResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

it('adds an absence to an employee as administrateur', function () {
    $employee = Employee::factory()->create();

    Livewire::actingAs(empAbsenceLwAdmin())
        ->test(Absences::class, ['employee' => $employee])
        ->set('type', Absence::TYPE_CONGE)
        ->set('start_datetime', '2026-09-01T09:00')
        ->set('end_datetime', '2026-09-05T18:00')
        ->call('addAbsence')
        ->assertHasNoErrors();

    expect($employee->absences()->count())->toBe(1);
});

it('cancels an absence from the employee panel', function () {
    $employee = Employee::factory()->create();
    $absence = Absence::factory()->create(['employee_id' => $employee->id, 'status' => Absence::STATUS_VALIDE]);

    Livewire::actingAs(empAbsenceLwAdmin())
        ->test(Absences::class, ['employee' => $employee])
        ->call('cancelAbsence', $absence->id);

    expect($absence->fresh()->status)->toBe(Absence::STATUS_ANNULE);
});

it('adding an absence through the employee panel recalculates the impacted schedule assignment', function () {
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
        $rotation, Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), empAbsenceLwAdmin()
    );

    Livewire::actingAs(empAbsenceLwAdmin())
        ->test(Absences::class, ['employee' => $employee])
        ->set('type', Absence::TYPE_CONGE)
        ->set('start_datetime', '2026-09-01T00:00')
        ->set('end_datetime', '2026-09-01T23:59')
        ->call('addAbsence')
        ->assertHasNoErrors();

    expect($schedule->assignments->first()->fresh()->status)->toBe(ScheduleAssignment::STATUS_ABSENT);
});

it('rule 9 — forbids a responsable_laboratoire from adding an absence for an employee of another laboratory, even via a direct Livewire call', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = empAbsenceLwResponsableFor($ownLab);
    $employeeInOtherLab = Employee::factory()->create(['laboratory_id' => $otherLab->id]);

    Livewire::actingAs($responsable)
        ->test(Absences::class, ['employee' => $employeeInOtherLab])
        ->set('type', Absence::TYPE_CONGE)
        ->set('start_datetime', '2026-09-01T09:00')
        ->set('end_datetime', '2026-09-05T18:00')
        ->call('addAbsence')
        ->assertForbidden();
});

it('allows a responsable_laboratoire to add an absence for an employee of their own laboratory', function () {
    $lab = Laboratory::factory()->create();
    $responsable = empAbsenceLwResponsableFor($lab);
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);

    Livewire::actingAs($responsable)
        ->test(Absences::class, ['employee' => $employee])
        ->set('type', Absence::TYPE_CONGE)
        ->set('start_datetime', '2026-09-01T09:00')
        ->set('end_datetime', '2026-09-05T18:00')
        ->call('addAbsence')
        ->assertHasNoErrors();

    expect($employee->absences()->count())->toBe(1);
});

it('lets an employe view their own absences on their employee record', function () {
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);
    $employeUser = User::factory()->create()->assignRole($role);
    $employee = Employee::factory()->create(['user_id' => $employeUser->id]);
    Absence::factory()->create(['employee_id' => $employee->id]);

    Livewire::actingAs($employeUser->fresh())
        ->test(Absences::class, ['employee' => $employee])
        ->assertOk()
        ->assertViewHas('absences', fn ($absences) => $absences->count() === 1);
});

it('forbids an employe from adding their own absence (consultation only)', function () {
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);
    $employeUser = User::factory()->create()->assignRole($role);
    $employee = Employee::factory()->create(['user_id' => $employeUser->id]);

    Livewire::actingAs($employeUser->fresh())
        ->test(Absences::class, ['employee' => $employee])
        ->set('type', Absence::TYPE_CONGE)
        ->set('start_datetime', '2026-09-01T09:00')
        ->set('end_datetime', '2026-09-05T18:00')
        ->call('addAbsence')
        ->assertForbidden();
});
