<?php

use App\Models\Absence;
use App\Models\Employee;
use App\Models\EmployeeAvailability;
use App\Models\Laboratory;
use App\Models\Profile;
use App\Models\Role;
use App\Models\Rotation;
use App\Models\RotationAssignment;
use App\Models\Skill;
use App\Models\User;

function routesEmpAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function routesEmpResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

it('renders the full employees index page', function () {
    Employee::factory()->create();

    $this->actingAs(routesEmpAdmin())
        ->get(route('employees.index'))
        ->assertOk();
});

it('renders the employee creation page', function () {
    Profile::factory()->create();

    $this->actingAs(routesEmpAdmin())
        ->get(route('employees.create'))
        ->assertOk();
});

it('renders the employee edit page', function () {
    $employee = Employee::factory()->create();

    $this->actingAs(routesEmpAdmin())
        ->get(route('employees.edit', $employee))
        ->assertOk();
});

it('renders the employee show page with the link-user-account section for an administrateur', function () {
    $employee = Employee::factory()->create();

    $this->actingAs(routesEmpAdmin())
        ->get(route('employees.show', $employee))
        ->assertOk()
        ->assertSee($employee->employee_number);
});

it('renders the profiles index page', function () {
    Profile::factory()->create();

    $this->actingAs(routesEmpAdmin())
        ->get(route('profiles.index'))
        ->assertOk();
});

it('renders the skills index page', function () {
    Skill::factory()->create();

    $this->actingAs(routesEmpAdmin())
        ->get(route('skills.index'))
        ->assertOk();
});

it('renders the employee show page with its skills and availabilities sections', function () {
    $employee = Employee::factory()->create();
    $skill = Skill::factory()->create();
    $employee->skills()->attach($skill->id, ['level' => 2]);
    EmployeeAvailability::factory()->create(['employee_id' => $employee->id, 'reason' => 'Formation continue']);

    $this->actingAs(routesEmpAdmin())
        ->get(route('employees.show', $employee))
        ->assertOk()
        ->assertSee($skill->name)
        ->assertSee('Formation continue');
});

it('renders the absences index page', function () {
    Absence::factory()->create();

    $this->actingAs(routesEmpAdmin())
        ->get(route('absences.index'))
        ->assertOk();
});

it('renders the employee show page with its absences section', function () {
    $employee = Employee::factory()->create();
    Absence::factory()->create(['employee_id' => $employee->id, 'comment' => 'Congé annuel']);

    $this->actingAs(routesEmpAdmin())
        ->get(route('employees.show', $employee))
        ->assertOk()
        ->assertSee('Congé annuel');
});

it('renders the rotations index page', function () {
    Rotation::factory()->create();

    $this->actingAs(routesEmpAdmin())
        ->get(route('rotations.index'))
        ->assertOk();
});

it('renders the employee show page with its rotation section', function () {
    $employee = Employee::factory()->create();
    $rotation = Rotation::factory()->create(['laboratory_id' => $employee->laboratory_id]);
    $week = $rotation->weeks()->create(['week_number' => 1]);
    RotationAssignment::factory()->create([
        'rotation_week_id' => $week->id,
        'employee_id' => $employee->id,
        'day_of_week' => 1,
        'is_rest_day' => true,
    ]);

    $this->actingAs(routesEmpAdmin())
        ->get(route('employees.show', $employee))
        ->assertOk()
        ->assertSee($rotation->name);
});

it('redirects guests to the login page for every employee and profile route', function () {
    $employee = Employee::factory()->create();

    $this->get(route('employees.index'))->assertRedirect(route('login'));
    $this->get(route('employees.create'))->assertRedirect(route('login'));
    $this->get(route('employees.show', $employee))->assertRedirect(route('login'));
    $this->get(route('profiles.index'))->assertRedirect(route('login'));
    $this->get(route('absences.index'))->assertRedirect(route('login'));
    $this->get(route('rotations.index'))->assertRedirect(route('login'));
});

it('rule 9 — a responsable_laboratoire gets a 403 when directly opening the URL of an employee from another laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = routesEmpResponsableFor($ownLab);
    $employeeInOtherLab = Employee::factory()->create(['laboratory_id' => $otherLab->id]);

    $this->actingAs($responsable)
        ->get(route('employees.show', $employeeInOtherLab))
        ->assertForbidden();

    $this->actingAs($responsable)
        ->get(route('employees.edit', $employeeInOtherLab))
        ->assertForbidden();
});

it('rule 6 — a responsable_laboratoire can open the show and edit URLs of an employee from their own laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $responsable = routesEmpResponsableFor($ownLab);
    $employee = Employee::factory()->create(['laboratory_id' => $ownLab->id]);

    $this->actingAs($responsable)
        ->get(route('employees.show', $employee))
        ->assertOk();

    $this->actingAs($responsable)
        ->get(route('employees.edit', $employee))
        ->assertOk();
});

it('rule 10 — an employe gets a 403 when directly opening the URL of another employee record', function () {
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);
    $user = User::factory()->create()->assignRole($role);
    Employee::factory()->create(['user_id' => $user->id]);
    $otherEmployee = Employee::factory()->create();

    $this->actingAs($user)
        ->get(route('employees.show', $otherEmployee))
        ->assertForbidden();
});

it('rule 10 — an employe can open the URL of their own employee record', function () {
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);
    $user = User::factory()->create()->assignRole($role);
    $ownEmployee = Employee::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->get(route('employees.show', $ownEmployee))
        ->assertOk();
});

it('rule 11 — a user without any role gets a 403 on every employee route', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create();

    $this->actingAs($user)->get(route('employees.index'))->assertForbidden();
    $this->actingAs($user)->get(route('employees.create'))->assertForbidden();
    $this->actingAs($user)->get(route('employees.show', $employee))->assertForbidden();
});
