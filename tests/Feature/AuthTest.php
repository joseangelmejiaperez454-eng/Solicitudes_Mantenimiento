<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_registro_publico_crea_solicitante_y_rechaza_duplicados(): void
    {
        $respuesta = $this->postJson('/api/auth/register', [
            'name' => 'Ana Pérez',
            'email' => 'ana@ejemplo.com',
            'password' => 'ClaveSegura123',
            'password_confirmation' => 'ClaveSegura123',
            'telefono' => '3001112233',
        ]);

        $respuesta->assertCreated()
            ->assertJsonPath('user.rol.nombre', Role::SOLICITANTE)
            ->assertJsonStructure(['token', 'user']);

        $duplicado = $this->postJson('/api/auth/register', [
            'name' => 'Ana Duplicada',
            'email' => 'ana@ejemplo.com',
            'password' => 'ClaveSegura123',
            'password_confirmation' => 'ClaveSegura123',
        ]);

        $duplicado->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_login_bloquea_tras_cinco_intentos_fallidos_y_rechaza_inactivos(): void
    {
        $inactivo = User::factory()->inactivo()->create([
            'email' => 'inactivo@ejemplo.com',
            'password' => Hash::make('ClaveSegura123'),
        ]);

        $this->postJson('/api/auth/login', [
            'email' => $inactivo->email,
            'password' => 'ClaveSegura123',
        ])->assertStatus(403);

        $activo = User::factory()->create([
            'email' => 'activo@ejemplo.com',
            'password' => Hash::make('ClaveSegura123'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => $activo->email,
                'password' => 'incorrecta',
            ])->assertStatus(401);
        }

        $this->postJson('/api/auth/login', [
            'email' => $activo->email,
            'password' => 'incorrecta',
        ])->assertStatus(429);
    }
}
