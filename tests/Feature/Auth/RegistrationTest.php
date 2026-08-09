<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Route;

test('the register route does not exist', function () {
    expect(Route::has('register'))->toBeFalse();
});

test('the register url is not reachable', function () {
    $this->get('/register')->assertNotFound();
});

test('the register url does not accept registration attempts', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
});

test('the welcome page does not display a register link', function () {
    $this->get('/')->assertDontSee('Register');
});

test('a newly created user has no role and no permissions until explicitly assigned', function () {
    $user = User::factory()->create();

    expect($user->role)->toBeNull()
        ->and($user->hasRole(Role::ADMINISTRATEUR))->toBeFalse()
        ->and($user->can('viewAny', User::class))->toBeFalse();
});
