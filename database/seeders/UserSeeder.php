<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $usuarios = [
            [
                'role' => Role::ADMINISTRADOR,
                'name' => 'Administrador Sistema',
                'email' => 'admin@mantenimiento.local',
                'telefono' => '3001000001',
            ],
            [
                'role' => Role::SUPERVISOR,
                'name' => 'Supervisor Mantenimiento',
                'email' => 'supervisor@mantenimiento.local',
                'telefono' => '3001000002',
            ],
            [
                'role' => Role::TECNICO,
                'name' => 'Técnico Principal',
                'email' => 'tecnico@mantenimiento.local',
                'telefono' => '3001000003',
            ],
            [
                'role' => Role::SOLICITANTE,
                'name' => 'Solicitante Demo',
                'email' => 'solicitante@mantenimiento.local',
                'telefono' => '3001000004',
            ],
        ];

        foreach ($usuarios as $datos) {
            $role = Role::where('nombre', $datos['role'])->firstOrFail();

            User::firstOrCreate(
                ['email' => $datos['email']],
                [
                    'role_id' => $role->id,
                    'name' => $datos['name'],
                    'password' => Hash::make('Password123!'),
                    'telefono' => $datos['telefono'],
                    'activo' => true,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
