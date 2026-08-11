<?php

use App\Livewire\Employees\Form;
use App\Livewire\Employees\Index;
use App\Livewire\Employees\LinkUserAccount;
use App\Livewire\Employees\Show;
use App\Models\Employee;
use App\Models\Laboratory;
use App\Models\Profile;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

function empLivewireAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function empLivewireResponsableFor(Laboratory $laboratory): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $user = User::factory()->create()->assignRole($role);

    Employee::factory()->create(['user_id' => $user->id, 'laboratory_id' => $laboratory->id]);

    return $user->fresh();
}

function empLivewireEmploye(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);

    return User::factory()->create()->assignRole($role);
}

// --- Index : scoping ---

it('shows an administrateur every employee regardless of laboratory', function () {
    Employee::factory()->count(3)->create();

    Livewire::actingAs(empLivewireAdmin())
        ->test(Index::class)
        ->assertOk()
        ->assertViewHas('employees', fn ($employees) => $employees->total() === 3);
});

it('rule 7 — scopes the index to the responsable_laboratoire own laboratory at the query level', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = empLivewireResponsableFor($ownLab);

    Employee::factory()->count(2)->create(['laboratory_id' => $ownLab->id]);
    Employee::factory()->count(5)->create(['laboratory_id' => $otherLab->id]);

    // Le responsable a lui-même un employé dans son labo (créé par le helper) : 2 + 1 = 3.
    Livewire::actingAs($responsable)
        ->test(Index::class)
        ->assertOk()
        ->assertViewHas('employees', fn ($employees) => $employees->total() === 3);
});

it('shows no employees to a responsable_laboratoire not linked to any employee, even if the filter is tampered with', function () {
    $role = Role::query()->firstOrCreate(['slug' => Role::RESPONSABLE_LABORATOIRE], ['name' => Role::RESPONSABLE_LABORATOIRE]);
    $responsable = User::factory()->create()->assignRole($role);
    $otherLab = Laboratory::factory()->create();
    Employee::factory()->count(3)->create(['laboratory_id' => $otherLab->id]);

    Livewire::actingAs($responsable)
        ->test(Index::class)
        ->set('laboratoryFilter', $otherLab->id)
        ->assertViewHas('employees', fn ($employees) => $employees->total() === 0);
});

it('forbids an employe from viewing the employees index', function () {
    Livewire::actingAs(empLivewireEmploye())
        ->test(Index::class)
        ->assertForbidden();
});

// --- Form ---

it('creates an employee as administrateur with a freely chosen laboratory', function () {
    $laboratory = Laboratory::factory()->create();
    $profile = Profile::factory()->create();

    Livewire::actingAs(empLivewireAdmin())
        ->test(Form::class)
        ->set('form.laboratory_id', $laboratory->id)
        ->set('form.profile_id', $profile->id)
        ->set('form.employee_number', 'EMP-ADMIN-1')
        ->set('form.first_name', 'Jean')
        ->set('form.last_name', 'Dupont')
        ->set('form.hire_date', '2024-01-01')
        ->set('form.contract_hours_week', 35)
        ->set('form.employment_type', 'cdi')
        ->call('save')
        ->assertRedirect();

    $employee = Employee::query()->where('employee_number', 'EMP-ADMIN-1')->firstOrFail();
    expect($employee->laboratory_id)->toBe($laboratory->id);
});

it('rule 8 — pins the laboratory to the responsable own laboratory even if the form is tampered with', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = empLivewireResponsableFor($ownLab);
    $profile = Profile::factory()->create();

    Livewire::actingAs($responsable)
        ->test(Form::class)
        ->set('form.laboratory_id', $otherLab->id) // tentative de contournement
        ->set('form.profile_id', $profile->id)
        ->set('form.employee_number', 'EMP-RESP-1')
        ->set('form.first_name', 'Marie')
        ->set('form.last_name', 'Curie')
        ->set('form.hire_date', '2024-01-01')
        ->set('form.contract_hours_week', 35)
        ->set('form.employment_type', 'cdi')
        ->call('save')
        ->assertRedirect();

    $employee = Employee::query()->where('employee_number', 'EMP-RESP-1')->firstOrFail();
    expect($employee->laboratory_id)->toBe($ownLab->id);
});

it('forbids an employe from accessing the employee creation form', function () {
    Livewire::actingAs(empLivewireEmploye())
        ->test(Form::class)
        ->assertForbidden();
});

it('rule 9 — forbids a responsable_laboratoire from editing an employee of another laboratory, even via a direct Livewire call', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = empLivewireResponsableFor($ownLab);
    $employeeInOtherLab = Employee::factory()->create(['laboratory_id' => $otherLab->id]);

    Livewire::actingAs($responsable)
        ->test(Form::class, ['employee' => $employeeInOtherLab])
        ->assertForbidden();
});

// --- Show / toggleActive ---

it('rule 10 — an employe can view their own employee record', function () {
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);
    $user = User::factory()->create()->assignRole($role);
    $employee = Employee::factory()->create(['user_id' => $user->id]);

    Livewire::actingAs($user)
        ->test(Show::class, ['employee' => $employee])
        ->assertOk();
});

it('rule 10 — an employe cannot view another employee record, even via a direct Livewire call', function () {
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);
    $user = User::factory()->create()->assignRole($role);
    Employee::factory()->create(['user_id' => $user->id]);
    $otherEmployee = Employee::factory()->create();

    Livewire::actingAs($user)
        ->test(Show::class, ['employee' => $otherEmployee])
        ->assertForbidden();
});

it('deactivates and reactivates an employee from the show page', function () {
    $employee = Employee::factory()->create(['active' => true]);

    $component = Livewire::actingAs(empLivewireAdmin())
        ->test(Show::class, ['employee' => $employee])
        ->call('toggleActive');

    expect($employee->fresh()->active)->toBeFalse();

    $component->call('toggleActive');

    expect($employee->fresh()->active)->toBeTrue();
});

it('rule 9 — a responsable_laboratoire cannot toggle the active state of an employee of another laboratory', function () {
    $ownLab = Laboratory::factory()->create();
    $otherLab = Laboratory::factory()->create();
    $responsable = empLivewireResponsableFor($ownLab);
    $employeeInOtherLab = Employee::factory()->create(['laboratory_id' => $otherLab->id, 'active' => true]);

    Livewire::actingAs($responsable)
        ->test(Show::class, ['employee' => $employeeInOtherLab])
        ->assertForbidden();
});

// --- LinkUserAccount : règle 5 ---

it('allows an administrateur to link a user account and assign a role explicitly', function () {
    $employee = Employee::factory()->create();
    $userToLink = User::factory()->create();
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);

    Livewire::actingAs(empLivewireAdmin())
        ->test(LinkUserAccount::class, ['employee' => $employee])
        ->set('user_id', $userToLink->id)
        ->set('role_id', $role->id)
        ->call('link')
        ->assertHasNoErrors();

    expect($employee->fresh()->user_id)->toBe($userToLink->id)
        ->and($userToLink->fresh()->role?->slug)->toBe(Role::EMPLOYE);
});

it('forbids a responsable_laboratoire from linking a user account, even to an employee of their own laboratory', function () {
    $lab = Laboratory::factory()->create();
    $responsable = empLivewireResponsableFor($lab);
    $employee = Employee::factory()->create(['laboratory_id' => $lab->id]);
    $userToLink = User::factory()->create();
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);

    Livewire::actingAs($responsable)
        ->test(LinkUserAccount::class, ['employee' => $employee])
        ->set('user_id', $userToLink->id)
        ->set('role_id', $role->id)
        ->call('link')
        ->assertForbidden();
});

it('allows an administrateur to unlink a user account', function () {
    $user = User::factory()->create();
    $employee = Employee::factory()->create(['user_id' => $user->id]);

    Livewire::actingAs(empLivewireAdmin())
        ->test(LinkUserAccount::class, ['employee' => $employee])
        ->call('unlink');

    expect($employee->fresh()->user_id)->toBeNull();
});
