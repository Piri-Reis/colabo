<?php

use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\QueryException;

it('belongs to a laboratory and a profile', function () {
    $laboratory = Laboratory::factory()->create();
    $profile = Profile::factory()->create();

    $employee = Employee::factory()->create([
        'laboratory_id' => $laboratory->id,
        'profile_id' => $profile->id,
    ]);

    expect($employee->laboratory->is($laboratory))->toBeTrue()
        ->and($employee->profile->is($profile))->toBeTrue();
});

it('requires a laboratory', function () {
    expect(fn () => Employee::factory()->create(['laboratory_id' => null]))
        ->toThrow(QueryException::class);
});

it('requires a profile', function () {
    expect(fn () => Employee::factory()->create(['profile_id' => null]))
        ->toThrow(QueryException::class);
});

it('allows a nullable and optional user link', function () {
    $employee = Employee::factory()->create();

    expect($employee->user_id)->toBeNull()
        ->and($employee->user)->toBeNull();
});

it('enforces a unique user_id when linked', function () {
    $user = User::factory()->create();
    Employee::factory()->create(['user_id' => $user->id]);

    expect(fn () => Employee::factory()->create(['user_id' => $user->id]))
        ->toThrow(QueryException::class);
});

it('enforces a unique employee_number', function () {
    Employee::factory()->create(['employee_number' => 'EMP-0001']);

    expect(fn () => Employee::factory()->create(['employee_number' => 'EMP-0001']))
        ->toThrow(QueryException::class);
});

it('allows contact and address fields to be null', function () {
    $employee = Employee::factory()->create([
        'email' => null,
        'phone' => null,
        'address' => null,
        'postal_code' => null,
        'city' => null,
    ]);

    expect($employee->email)->toBeNull()
        ->and($employee->phone)->toBeNull()
        ->and($employee->address)->toBeNull()
        ->and($employee->postal_code)->toBeNull()
        ->and($employee->city)->toBeNull();
});

it('casts hire_date, contract_hours_week and active', function () {
    $employee = Employee::factory()->create([
        'hire_date' => '2024-01-15',
        'contract_hours_week' => 35,
        'active' => 1,
    ]);

    expect($employee->hire_date->toDateString())->toBe('2024-01-15')
        ->and($employee->contract_hours_week)->toBeInt()
        ->and($employee->active)->toBeTrue();
});

it('never mass-assigns user_id even if attempted', function () {
    $user = User::factory()->create();

    $employee = new Employee([
        'laboratory_id' => Laboratory::factory()->create()->id,
        'profile_id' => Profile::factory()->create()->id,
        'employee_number' => 'EMP-9999',
        'first_name' => 'Jean',
        'last_name' => 'Dupont',
        'hire_date' => '2024-01-01',
        'contract_hours_week' => 35,
        'employment_type' => Employee::CDI,
        'user_id' => $user->id,
    ]);

    expect($employee->user_id)->toBeNull();
});

it('only accepts the four defined employment types', function () {
    expect(Employee::EMPLOYMENT_TYPES)->toEqualCanonicalizing([
        Employee::CDI,
        Employee::CDD,
        Employee::TEMPS_PARTIEL,
        Employee::AUTRE,
    ]);
});
