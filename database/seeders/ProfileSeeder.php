<?php

namespace Database\Seeders;

use App\Models\Profile;
use Illuminate\Database\Seeder;

class ProfileSeeder extends Seeder
{
    /**
     * Seed the application's initial business profiles.
     */
    public function run(): void
    {
        $profiles = [
            ['slug' => Profile::TECHNICIEN, 'name' => 'Technicien'],
            ['slug' => Profile::SECRETAIRE, 'name' => 'Secrétaire'],
        ];

        foreach ($profiles as $profile) {
            Profile::query()->updateOrCreate(['slug' => $profile['slug']], $profile);
        }
    }
}
