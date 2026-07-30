<?php

namespace Database\Seeders;

use App\Enums\AppRole;
use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (AppRole::cases() as $role) {
            Role::firstOrCreate(
                ['number' => $role->value],
                ['name' => $role->label()]
            );
        }
    }
}
