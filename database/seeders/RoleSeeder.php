<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed the application's default roles.
     */
    public function run(): void
    {
        $roles = [
            ['slug' => Role::ADMINISTRATEUR, 'name' => 'Administrateur'],
            ['slug' => Role::RESPONSABLE_LABORATOIRE, 'name' => 'Responsable de laboratoire'],
            ['slug' => Role::EMPLOYE, 'name' => 'Employé'],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(['slug' => $role['slug']], $role);
        }
    }
}
