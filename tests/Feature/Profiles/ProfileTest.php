<?php

use App\Models\Employee;
use App\Models\Profile;
use Database\Seeders\ProfileSeeder;
use Illuminate\Database\QueryException;

it('seeds the technicien and secretaire profiles', function () {
    $this->seed(ProfileSeeder::class);

    expect(Profile::query()->pluck('slug')->all())->toEqualCanonicalizing([
        Profile::TECHNICIEN,
        Profile::SECRETAIRE,
    ]);
});

it('is idempotent when seeded twice', function () {
    $this->seed(ProfileSeeder::class);
    $this->seed(ProfileSeeder::class);

    expect(Profile::query()->count())->toBe(2);
});

it('casts active to boolean', function () {
    $profile = Profile::factory()->create(['active' => 1]);

    expect($profile->active)->toBeTrue();
});

it('enforces a unique slug', function () {
    Profile::factory()->create(['slug' => 'duplicate-slug']);

    expect(fn () => Profile::factory()->create(['slug' => 'duplicate-slug']))
        ->toThrow(QueryException::class);
});

it('has many employees', function () {
    $profile = Profile::factory()->create();
    Employee::factory()->count(2)->create(['profile_id' => $profile->id]);

    expect($profile->employees)->toHaveCount(2);
});
