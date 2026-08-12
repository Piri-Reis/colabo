<?php

use App\Models\Employee;
use App\Models\EmployeeAvailability;
use App\Models\Laboratory;
use App\Models\Profile;
use App\Models\Role;
use App\Models\Skill;
use App\Models\User;
use App\Services\EmployeeService;
use Illuminate\Auth\Access\AuthorizationException;

beforeEach(function () {
    $this->service = app(EmployeeService::class);
});

function serviceAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function serviceResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create([
        'user_id' => $user->id,
        'laboratory_id' => $laboratory->id,
    ]);

    return $user->fresh();
}

function serviceResponsableWithoutEmployee(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);

    return User::factory()->create()->assignRole($role);
}

function serviceEmployeeData(int $laboratoryId, int $profileId): array
{
    return [
        'laboratory_id' => $laboratoryId,
        'profile_id' => $profileId,
        'employee_number' => 'EMP-'.fake()->unique()->numberBetween(10000, 99999),
        'first_name' => 'Jean',
        'last_name' => 'Dupont',
        'hire_date' => '2024-01-01',
        'contract_hours_week' => 35,
        'employment_type' => Employee::CDI,
        'active' => true,
    ];
}

// --- create() ---

test('an administrateur can create an employee in any laboratory', function () {
    $admin = serviceAdmin();
    $laboratory = Laboratory::factory()->create();
    $profile = Profile::factory()->create();

    $employee = $this->service->create(serviceEmployeeData($laboratory->id, $profile->id), $admin);

    expect($employee->laboratory_id)->toBe($laboratory->id);
});

test('a responsable_laboratoire creating an employee is always pinned to their own laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = serviceResponsableFor($ownLab);
    $profile = Profile::factory()->create();

    // Tentative de création dans un autre laboratoire que le sien.
    $employee = $this->service->create(serviceEmployeeData($otherLab->id, $profile->id), $responsable);

    expect($employee->laboratory_id)->toBe($ownLab->id)
        ->and($employee->laboratory_id)->not->toBe($otherLab->id);
});

test('a responsable_laboratoire without a linked employee cannot create an employee', function () {
    $responsable = serviceResponsableWithoutEmployee();
    $laboratory = Laboratory::factory()->create();
    $profile = Profile::factory()->create();

    expect(fn () => $this->service->create(serviceEmployeeData($laboratory->id, $profile->id), $responsable))
        ->toThrow(AuthorizationException::class);
});

test('an employe cannot create an employee', function () {
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);
    $employe = User::factory()->create()->assignRole($role);
    $laboratory = Laboratory::factory()->create();
    $profile = Profile::factory()->create();

    expect(fn () => $this->service->create(serviceEmployeeData($laboratory->id, $profile->id), $employe))
        ->toThrow(AuthorizationException::class);
});

// --- update() : règles 6, 7, 8, 9 ---

test('a responsable_laboratoire can update an employee of their own laboratory', function () {
    $lab = Laboratory::factory()->create();
    $responsable = serviceResponsableFor($lab);
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id, 'first_name' => 'Ancien']);

    $updated = $this->service->update($employee, ['first_name' => 'Nouveau'] + $employee->only([
        'laboratory_id', 'profile_id', 'employee_number', 'last_name', 'hire_date',
        'contract_hours_week', 'employment_type', 'active',
    ]), $responsable);

    expect($updated->first_name)->toBe('Nouveau');
});

test('rule 8 — a responsable_laboratoire can never move an employee to another laboratory, even via a direct service call', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = serviceResponsableFor($ownLab);
    $employee = Employee::factory()->create(['laboratory_id' => $ownLab->id]);

    $updated = $this->service->update($employee, ['laboratory_id' => $otherLab->id] + $employee->only([
        'profile_id', 'employee_number', 'first_name', 'last_name', 'hire_date',
        'contract_hours_week', 'employment_type', 'active',
    ]), $responsable);

    expect($updated->laboratory_id)->toBe($ownLab->id);
});

test('rule 9 — a responsable_laboratoire cannot update an employee of another laboratory even via a direct service call', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = serviceResponsableFor($ownLab);
    $employeeInOtherLab = Employee::factory()->create(['laboratory_id' => $otherLab->id]);

    expect(fn () => $this->service->update($employeeInOtherLab, ['first_name' => 'Intrus'], $responsable))
        ->toThrow(AuthorizationException::class);

    expect($employeeInOtherLab->fresh()->first_name)->not->toBe('Intrus');
});

test('rule 9 — a responsable_laboratoire cannot deactivate an employee of another laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = serviceResponsableFor($ownLab);
    $employeeInOtherLab = Employee::factory()->create(['laboratory_id' => $otherLab->id, 'active' => true]);

    expect(fn () => $this->service->deactivate($employeeInOtherLab, $responsable))
        ->toThrow(AuthorizationException::class);

    expect($employeeInOtherLab->fresh()->active)->toBeTrue();
});

test('an administrateur can move an employee to another laboratory', function () {
    $labA = Laboratory::factory()->create();
    $labB = Laboratory::factory()->create();
    $admin = serviceAdmin();
    $employee = Employee::factory()->create(['laboratory_id' => $labA->id]);

    $updated = $this->service->update($employee, ['laboratory_id' => $labB->id] + $employee->only([
        'profile_id', 'employee_number', 'first_name', 'last_name', 'hire_date',
        'contract_hours_week', 'employment_type', 'active',
    ]), $admin);

    expect($updated->laboratory_id)->toBe($labB->id);
});

test('deactivate and activate toggle the active flag for an authorized actor', function () {
    $admin = serviceAdmin();
    $employee = Employee::factory()->create(['active' => true]);

    $this->service->deactivate($employee, $admin);
    expect($employee->fresh()->active)->toBeFalse();

    $this->service->activate($employee, $admin);
    expect($employee->fresh()->active)->toBeTrue();
});

// --- linkUserAccount() / unlinkUserAccount() : règle 5 ---

test('an administrateur can link a user account and explicitly assign a role', function () {
    $admin = serviceAdmin();
    $employee = Employee::factory()->create();
    $userToLink = User::factory()->create();
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);

    $updated = $this->service->linkUserAccount($employee, $userToLink, $role, $admin);

    expect($updated->user_id)->toBe($userToLink->id)
        ->and($userToLink->fresh()->role?->slug)->toBe(Role::EMPLOYE);
});

test('a responsable_laboratoire cannot link a user account, even to an employee of their own laboratory', function () {
    $lab = Laboratory::factory()->create();
    $responsable = serviceResponsableFor($lab);
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $userToLink = User::factory()->create();
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);

    expect(fn () => $this->service->linkUserAccount($employee, $userToLink, $role, $responsable))
        ->toThrow(AuthorizationException::class);

    expect($employee->fresh()->user_id)->toBeNull();
});

test('linking fails if the employee is already linked', function () {
    $admin = serviceAdmin();
    $existingUser = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $existingUser->id]);
    $anotherUser = User::factory()->create();
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);

    expect(fn () => $this->service->linkUserAccount($employee, $anotherUser, $role, $admin))
        ->toThrow(RuntimeException::class);
});

test('linking fails if the user is already linked to another employee', function () {
    $admin = serviceAdmin();
    $userAlreadyLinked = User::factory()->create();
    Employee::factory()->create(['user_id' => $userAlreadyLinked->id]);
    $newEmployee = Employee::factory()->create();
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);

    expect(fn () => $this->service->linkUserAccount($newEmployee, $userAlreadyLinked, $role, $admin))
        ->toThrow(RuntimeException::class);
});

test('an administrateur can unlink a user account without changing its role', function () {
    $admin = serviceAdmin();
    $user = User::factory()->create();
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);
    $user->assignRole($role);
    $employee = Employee::factory()->create(['user_id' => $user->id]);

    $updated = $this->service->unlinkUserAccount($employee, $admin);

    expect($updated->user_id)->toBeNull()
        ->and($user->fresh()->role?->slug)->toBe(Role::EMPLOYE);
});

test('a responsable_laboratoire cannot unlink a user account', function () {
    $lab = Laboratory::factory()->create();
    $responsable = serviceResponsableFor($lab);
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $lab->id]);

    expect(fn () => $this->service->unlinkUserAccount($employee, $responsable))
        ->toThrow(AuthorizationException::class);

    expect($employee->fresh()->user_id)->toBe($user->id);
});

// --- assignSkill() / removeSkill() ---

test('a responsable_laboratoire can assign a skill to an employee of their own laboratory', function () {
    $lab = Laboratory::factory()->create();
    $responsable = serviceResponsableFor($lab);
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $skill = Skill::factory()->create();

    $this->service->assignSkill($employee, $skill, ['level' => 2, 'valid_from' => null, 'valid_until' => null], $responsable);

    expect($employee->skills()->where('skill_id', $skill->id)->first()->pivot->level)->toBe(2);
});

test('assignSkill is idempotent for an already attached skill (single row per pair)', function () {
    $admin = serviceAdmin();
    $employee = Employee::factory()->create();
    $skill = Skill::factory()->create();

    $this->service->assignSkill($employee, $skill, ['level' => 1], $admin);
    $this->service->assignSkill($employee, $skill, ['level' => 5], $admin);

    expect($employee->skills()->count())->toBe(1)
        ->and($employee->skills()->first()->pivot->level)->toBe(5);
});

test('rule 9 (extended) — a responsable_laboratoire cannot assign a skill to an employee of another laboratory, even via a direct service call', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = serviceResponsableFor($ownLab);
    $employeeInOtherLab = Employee::factory()->create(['laboratory_id' => $otherLab->id]);
    $skill = Skill::factory()->create();

    expect(fn () => $this->service->assignSkill($employeeInOtherLab, $skill, ['level' => 1], $responsable))
        ->toThrow(AuthorizationException::class);

    expect($employeeInOtherLab->skills()->count())->toBe(0);
});

test('an administrateur can remove a skill from an employee', function () {
    $admin = serviceAdmin();
    $employee = Employee::factory()->create();
    $skill = Skill::factory()->create();
    $employee->skills()->attach($skill->id);

    $this->service->removeSkill($employee, $skill, $admin);

    expect($employee->skills()->count())->toBe(0);
});

test('rule 9 (extended) — a responsable_laboratoire cannot remove a skill from an employee of another laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = serviceResponsableFor($ownLab);
    $employeeInOtherLab = Employee::factory()->create(['laboratory_id' => $otherLab->id]);
    $skill = Skill::factory()->create();
    $employeeInOtherLab->skills()->attach($skill->id);

    expect(fn () => $this->service->removeSkill($employeeInOtherLab, $skill, $responsable))
        ->toThrow(AuthorizationException::class);

    expect($employeeInOtherLab->skills()->count())->toBe(1);
});

// --- addAvailability() / removeAvailability() ---

test('a responsable_laboratoire can add an availability entry for an employee of their own laboratory', function () {
    $lab = Laboratory::factory()->create();
    $responsable = serviceResponsableFor($lab);
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);

    $availability = $this->service->addAvailability($employee, [
        'date' => '2026-09-01',
        'available' => false,
        'reason' => 'Formation',
    ], $responsable);

    expect($availability->employee_id)->toBe($employee->id)
        ->and($availability->available)->toBeFalse();
});

test('rule 9 (extended) — a responsable_laboratoire cannot add an availability entry for an employee of another laboratory, even via a direct service call', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = serviceResponsableFor($ownLab);
    $employeeInOtherLab = Employee::factory()->create(['laboratory_id' => $otherLab->id]);

    expect(fn () => $this->service->addAvailability($employeeInOtherLab, [
        'date' => '2026-09-01',
        'available' => false,
    ], $responsable))->toThrow(AuthorizationException::class);

    expect($employeeInOtherLab->availabilities()->count())->toBe(0);
});

test('an administrateur can remove an availability entry', function () {
    $admin = serviceAdmin();
    $employee = Employee::factory()->create();
    $availability = EmployeeAvailability::factory()->create(['employee_id' => $employee->id]);

    $this->service->removeAvailability($employee, $availability, $admin);

    expect($employee->availabilities()->count())->toBe(0);
});

test('rule 9 (extended) — a responsable_laboratoire cannot remove an availability entry of an employee from another laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = serviceResponsableFor($ownLab);
    $employeeInOtherLab = Employee::factory()->create(['laboratory_id' => $otherLab->id]);
    $availability = EmployeeAvailability::factory()->create(['employee_id' => $employeeInOtherLab->id]);

    expect(fn () => $this->service->removeAvailability($employeeInOtherLab, $availability, $responsable))
        ->toThrow(AuthorizationException::class);

    expect($employeeInOtherLab->availabilities()->count())->toBe(1);
});
