<?php

use App\Livewire\Laboratories\Closures;
use App\Livewire\Laboratories\Form;
use App\Livewire\Laboratories\HolidayExceptions;
use App\Livewire\Laboratories\Index;
use App\Livewire\Laboratories\Show;
use App\Models\Holiday;
use App\Models\Laboratory;
use App\Models\LaboratoryClosure;
use App\Models\Role;
use App\Models\User;
use Livewire\Livewire;

function livewireAdmin(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::ADMINISTRATEUR], ['name' => Role::ADMINISTRATEUR]);

    return User::factory()->create()->assignRole($role);
}

function livewireEmploye(): User
{
    $role = Role::query()->firstOrCreate(['slug' => Role::EMPLOYE], ['name' => Role::EMPLOYE]);

    return User::factory()->create()->assignRole($role);
}

function defaultOpeningHours(): array
{
    return collect(range(0, 6))->map(fn (int $day) => [
        'day_of_week' => $day,
        'is_open' => in_array($day, [1, 2, 3, 4, 5], true),
        'opening_time' => in_array($day, [1, 2, 3, 4, 5], true) ? '08:00' : null,
        'closing_time' => in_array($day, [1, 2, 3, 4, 5], true) ? '18:00' : null,
    ])->all();
}

// --- Index ---

it('lists laboratories to an administrateur', function () {
    Laboratory::factory()->count(2)->create();

    Livewire::actingAs(livewireAdmin())
        ->test(Index::class)
        ->assertOk()
        ->assertViewHas('laboratories', fn ($laboratories) => $laboratories->count() === 2);
});

it('forbids an employe from viewing the laboratory index', function () {
    Livewire::actingAs(livewireEmploye())
        ->test(Index::class)
        ->assertForbidden();
});

// --- Form (create/edit) ---

it('creates a laboratory with its opening hours through the form', function () {
    Livewire::actingAs(livewireAdmin())
        ->test(Form::class)
        ->set('form.name', 'Laboratoire Test')
        ->set('form.code', 'LAB-FORM')
        ->set('form.timezone', 'Europe/Paris')
        ->set('form.openingHours', defaultOpeningHours())
        ->call('save')
        ->assertRedirect();

    $laboratory = Laboratory::query()->where('code', 'LAB-FORM')->firstOrFail();

    expect($laboratory->name)->toBe('Laboratoire Test')
        ->and($laboratory->openingHours()->where('is_open', true)->count())->toBe(5);
});

it('rejects a laboratory form with a missing name', function () {
    Livewire::actingAs(livewireAdmin())
        ->test(Form::class)
        ->set('form.code', 'LAB-NONAME')
        ->set('form.openingHours', defaultOpeningHours())
        ->call('save')
        ->assertHasErrors(['form.name' => 'required']);
});

it('rejects a laboratory form with a duplicate code', function () {
    Laboratory::factory()->create(['code' => 'LAB-DUP']);

    Livewire::actingAs(livewireAdmin())
        ->test(Form::class)
        ->set('form.name', 'Autre labo')
        ->set('form.code', 'LAB-DUP')
        ->set('form.openingHours', defaultOpeningHours())
        ->call('save')
        ->assertHasErrors(['form.code']);
});

it('rejects opening hours where closing time is not after opening time', function () {
    $hours = defaultOpeningHours();
    $hours[1]['closing_time'] = '07:00'; // avant l'heure d'ouverture (08:00)

    Livewire::actingAs(livewireAdmin())
        ->test(Form::class)
        ->set('form.name', 'Labo Incohérent')
        ->set('form.code', 'LAB-INCOHERENT')
        ->set('form.openingHours', $hours)
        ->call('save')
        ->assertHasErrors(['form.openingHours.1.closing_time']);
});

it('forbids a non administrateur from accessing the laboratory form', function () {
    Livewire::actingAs(livewireEmploye())
        ->test(Form::class)
        ->assertForbidden();
});

it('preloads existing data when editing a laboratory', function () {
    $laboratory = Laboratory::factory()->create(['name' => 'Labo Existant']);
    $laboratory->openingHours()->create(['day_of_week' => 1, 'is_open' => true, 'opening_time' => '09:00', 'closing_time' => '17:00']);

    Livewire::actingAs(livewireAdmin())
        ->test(Form::class, ['laboratory' => $laboratory])
        ->assertSet('form.name', 'Labo Existant')
        ->assertSet('form.openingHours.1.opening_time', '09:00');
});

// --- Show / toggleActive ---

it('shows a laboratory to an administrateur', function () {
    $laboratory = Laboratory::factory()->create();

    // Le nom du laboratoire est rendu dans le slot "header", assemblé uniquement
    // par le layout au niveau HTTP complet (voir LaboratoryRoutesTest) — ici on
    // vérifie seulement que le composant s'affiche sans erreur pour un administrateur.
    Livewire::actingAs(livewireAdmin())
        ->test(Show::class, ['laboratory' => $laboratory])
        ->assertOk()
        ->assertSee($laboratory->code);
});

it('forbids an employe from viewing a laboratory', function () {
    $laboratory = Laboratory::factory()->create();

    Livewire::actingAs(livewireEmploye())
        ->test(Show::class, ['laboratory' => $laboratory])
        ->assertForbidden();
});

it('deactivates and reactivates a laboratory from the show page', function () {
    $laboratory = Laboratory::factory()->create(['active' => true]);

    $component = Livewire::actingAs(livewireAdmin())
        ->test(Show::class, ['laboratory' => $laboratory])
        ->call('toggleActive');

    expect($laboratory->fresh()->active)->toBeFalse();

    $component->call('toggleActive');

    expect($laboratory->fresh()->active)->toBeTrue();
});

// --- Closures ---

it('adds an exceptional closure to a laboratory', function () {
    $laboratory = Laboratory::factory()->create();

    Livewire::actingAs(livewireAdmin())
        ->test(Closures::class, ['laboratory' => $laboratory])
        ->set('start_datetime', now()->addDay()->format('Y-m-d\TH:i'))
        ->set('end_datetime', now()->addDays(2)->format('Y-m-d\TH:i'))
        ->set('type', LaboratoryClosure::FERMETURE_EXCEPTIONNELLE)
        ->set('reason', 'Travaux')
        ->call('addClosure')
        ->assertHasNoErrors();

    expect($laboratory->closures()->count())->toBe(1);
});

it('rejects a closure ending before it starts', function () {
    $laboratory = Laboratory::factory()->create();

    Livewire::actingAs(livewireAdmin())
        ->test(Closures::class, ['laboratory' => $laboratory])
        ->set('start_datetime', now()->addDays(2)->format('Y-m-d\TH:i'))
        ->set('end_datetime', now()->addDay()->format('Y-m-d\TH:i'))
        ->set('type', LaboratoryClosure::AUTRE)
        ->call('addClosure')
        ->assertHasErrors(['end_datetime']);
});

it('forbids a non administrateur from adding a closure', function () {
    $laboratory = Laboratory::factory()->create();

    Livewire::actingAs(livewireEmploye())
        ->test(Closures::class, ['laboratory' => $laboratory])
        ->set('start_datetime', now()->addDay()->format('Y-m-d\TH:i'))
        ->set('end_datetime', now()->addDays(2)->format('Y-m-d\TH:i'))
        ->call('addClosure')
        ->assertForbidden();
});

// --- Holiday exceptions ---

it('adds a holiday opening exception to a laboratory', function () {
    $laboratory = Laboratory::factory()->create();
    $holiday = Holiday::factory()->create();

    Livewire::actingAs(livewireAdmin())
        ->test(HolidayExceptions::class, ['laboratory' => $laboratory])
        ->set('holiday_id', $holiday->id)
        ->set('opening_time', '08:00')
        ->set('closing_time', '12:00')
        ->call('addException')
        ->assertHasNoErrors();

    expect($laboratory->holidayExceptions()->count())->toBe(1);
});

it('rejects a duplicate holiday exception for the same laboratory', function () {
    $laboratory = Laboratory::factory()->create();
    $holiday = Holiday::factory()->create();
    $laboratory->holidayExceptions()->create(['holiday_id' => $holiday->id]);

    Livewire::actingAs(livewireAdmin())
        ->test(HolidayExceptions::class, ['laboratory' => $laboratory])
        ->set('holiday_id', $holiday->id)
        ->call('addException')
        ->assertHasErrors(['holiday_id']);
});

it('forbids a non administrateur from adding a holiday exception', function () {
    $laboratory = Laboratory::factory()->create();
    $holiday = Holiday::factory()->create();

    Livewire::actingAs(livewireEmploye())
        ->test(HolidayExceptions::class, ['laboratory' => $laboratory])
        ->set('holiday_id', $holiday->id)
        ->call('addException')
        ->assertForbidden();
});
