<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            Role::SOLICITANTE,
            Role::TECNICO,
            Role::SUPERVISOR,
            Role::ADMINISTRADOR,
        ];

        foreach ($roles as $nombre) {
            Role::firstOrCreate(['nombre' => $nombre]);
        }
    }
}
