<?php

use App\Livewire\Schedules\Grid;
use App\Models\Absence;
use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\LaboratoryOpeningHour;
use App\Models\Position;
use App\Models\PositionSchedule;
use App\Models\Profile;
use App\Models\Replacement;
use App\Models\Role;
use App\Models\Rotation;
use App\Models\RotationAssignment;
use App\Models\RotationWeek;
use App\Models\Schedule;
use App\Models\ScheduleAssignment;
use App\Models\User;
use App\Services\PlanningService;
use App\Services\ReplacementService;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

function gridReplacementAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function gridReplacementResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

/**
 * @return array{lab: Laboratory, replacement: Employee, schedule: Schedule, original: ScheduleAssignment}
 */
function gridReplacementScenario(): array
{
    $lab = Laboratory::factory()->create();
    LaboratoryOpeningHour::query()->create([
        'laboratory_id' => $lab->id, 'day_of_week' => 2, 'is_open' => true,
        'opening_time' => '08:00', 'closing_time' => '18:00',
    ]);
    $profile = Profile::factory()->create();
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id, 'profile_id' => $profile->id]);
    $replacement = Employee::factory()->create(['laboratory_id' => $lab->id, 'profile_id' => $profile->id]);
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

    $admin = gridReplacementAdmin();
    $schedule = app(PlanningService::class)->generate($rotation, Carbon::parse('2026-09-01'), Carbon::parse('2026-09-01'), $admin);

    $absence = Absence::factory()->create([
        'employee_id' => $employee->id, 'type' => Absence::TYPE_MALADIE, 'status' => Absence::STATUS_VALIDE,
        'start_datetime' => '2026-09-01 00:00:00', 'end_datetime' => '2026-09-01 23:59:59',
    ]);
    app(PlanningService::class)->recalculateForAbsence($absence, $admin);

    $original = $schedule->assignments->first()->fresh();

    return compact('lab', 'replacement', 'schedule', 'original');
}

it('lists candidates when finding a replacement for a non-covered case', function () {
    $s = gridReplacementScenario();

    Livewire::actingAs(gridReplacementAdmin())
        ->test(Grid::class, ['schedule' => $s['schedule']])
        ->call('findReplacement', $s['original']->id)
        ->assertViewHas('replacementCandidates', fn ($candidates) => $candidates->pluck('id')->contains($s['replacement']->id));
});

it('confirms a replacement and creates the resulting assignment', function () {
    $s = gridReplacementScenario();

    Livewire::actingAs(gridReplacementAdmin())
        ->test(Grid::class, ['schedule' => $s['schedule']])
        ->call('findReplacement', $s['original']->id)
        ->set('replacement_reason', 'congé maladie')
        ->call('confirmReplacement', $s['replacement']->id)
        ->assertHasNoErrors();

    $newRow = ScheduleAssignment::where('replacement_for_id', $s['original']->id)->sole();
    expect($newRow->employee_id)->toBe($s['replacement']->id)
        ->and($newRow->status)->toBe(ScheduleAssignment::STATUS_REMPLACEMENT);
});

it('cancels an active replacement from the grid', function () {
    $s = gridReplacementScenario();
    $admin = gridReplacementAdmin();
    $replacement = app(ReplacementService::class)->create($s['original'], $s['replacement'], null, $admin);
    $replacementRow = ScheduleAssignment::where('replacement_for_id', $s['original']->id)->sole();

    Livewire::actingAs($admin)
        ->test(Grid::class, ['schedule' => $s['schedule']])
        ->call('cancelReplacement', $replacementRow->id)
        ->assertHasNoErrors();

    expect(ScheduleAssignment::whereKey($replacementRow->id)->exists())->toBeFalse()
        ->and($replacement->fresh()->status)->toBe(Replacement::STATUS_ANNULE);
});

it('forbids a responsable_laboratoire from finding a replacement in another laboratory, even via a direct Livewire call', function () {
    $s = gridReplacementScenario();
    $otherLab = Laboratory::factory()->create();
    $responsable = gridReplacementResponsableFor($otherLab);

    Livewire::actingAs($responsable)
        ->test(Grid::class, ['schedule' => $s['schedule']])
        ->call('findReplacement', $s['original']->id)
        ->assertForbidden();
});
