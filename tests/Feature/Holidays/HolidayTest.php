<?php

use App\Livewire\Holidays\Index;
use App\Models\Holiday;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Livewire\Livewire;

function holidayUserWithRole(string $slug): User
{
    $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);

    return User::factory()->create()->assignRole($role);
}

it('casts date and active correctly', function () {
    $holiday = Holiday::factory()->create(['date' => '2026-12-25', 'active' => 1]);

    expect($holiday->date->toDateString())->toBe('2026-12-25')
        ->and($holiday->active)->toBeTrue();
});

it('enforces a unique date', function () {
    Holiday::factory()->create(['date' => '2026-12-25']);

    expect(fn () => Holiday::factory()->create(['date' => '2026-12-25']))
        ->toThrow(QueryException::class);
});

it('allows only an administrateur to manage holidays', function () {
    $admin = holidayUserWithRole(Role::ADMINISTRATEUR);
    $employe = holidayUserWithRole(Role::EMPLOYE);
    $holiday = Holiday::factory()->create();

    expect($admin->can('viewAny', Holiday::class))->toBeTrue()
        ->and($admin->can('create', Holiday::class))->toBeTrue()
        ->and($admin->can('update', $holiday))->toBeTrue()
        ->and($employe->can('viewAny', Holiday::class))->toBeFalse()
        ->and($employe->can('create', Holiday::class))->toBeFalse()
        ->and($employe->can('update', $holiday))->toBeFalse();
});

it('adds a holiday through the Livewire index', function () {
    Livewire::actingAs(holidayUserWithRole(Role::ADMINISTRATEUR))
        ->test(Index::class)
        ->set('date', '2026-12-25')
        ->set('name', 'Noël')
        ->call('addHoliday')
        ->assertHasNoErrors();

    expect(Holiday::query()->where('date', '2026-12-25')->exists())->toBeTrue();
});

it('rejects a duplicate holiday date', function () {
    Holiday::factory()->create(['date' => '2026-12-25']);

    Livewire::actingAs(holidayUserWithRole(Role::ADMINISTRATEUR))
        ->test(Index::class)
        ->set('date', '2026-12-25')
        ->set('name', 'Doublon')
        ->call('addHoliday')
        ->assertHasErrors(['date']);
});

it('toggles a holiday active state', function () {
    $holiday = Holiday::factory()->create(['active' => true]);

    Livewire::actingAs(holidayUserWithRole(Role::ADMINISTRATEUR))
        ->test(Index::class)
        ->call('toggleActive', $holiday->id);

    expect($holiday->fresh()->active)->toBeFalse();
});

it('forbids an employe from accessing the holidays index', function () {
    Livewire::actingAs(holidayUserWithRole(Role::EMPLOYE))
        ->test(Index::class)
        ->assertForbidden();
});
