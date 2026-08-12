<?php

use App\Models\Employee;
use App\Models\Skill;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('allows an employee to have many skills with a level and validity window', function () {
    $employee = Employee::factory()->create();
    $skillA = Skill::factory()->create();
    $skillB = Skill::factory()->create();

    $employee->skills()->attach($skillA->id, ['level' => 2]);
    $employee->skills()->attach($skillB->id, ['level' => null]);

    expect($employee->skills)->toHaveCount(2)
        ->and($employee->skills->firstWhere('id', $skillA->id)->pivot->level)->toBe(2)
        ->and($employee->skills->firstWhere('id', $skillB->id)->pivot->level)->toBeNull();
});

it('enforces a single row per employee/skill pair', function () {
    $employee = Employee::factory()->create();
    $skill = Skill::factory()->create();

    $employee->skills()->attach($skill->id, ['level' => 1]);

    expect(fn () => DB::table('employee_skill')->insert([
        'employee_id' => $employee->id,
        'skill_id' => $skill->id,
        'level' => 2,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('cascades deletion of the pivot row when the employee is deleted', function () {
    $employee = Employee::factory()->create();
    $skill = Skill::factory()->create();
    $employee->skills()->attach($skill->id);

    $employeeId = $employee->id;
    $employee->delete();

    expect(DB::table('employee_skill')->where('employee_id', $employeeId)->count())->toBe(0);
});

it('allows detaching a skill from an employee', function () {
    $employee = Employee::factory()->create();
    $skill = Skill::factory()->create();
    $employee->skills()->attach($skill->id);

    $employee->skills()->detach($skill->id);

    expect($employee->skills()->count())->toBe(0);
});
