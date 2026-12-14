<?php

namespace Tests\Feature;

use App\Models\Estado;
use App\Models\Role;
use App\Models\Solicitud;
use App\Models\User;
use Database\Seeders\CategoriaSeeder;
use Database\Seeders\EstadoSeeder;
use Database\Seeders\PrioridadSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UbicacionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AutorizacionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleSeeder::class,
            EstadoSeeder::class,
            PrioridadSeeder::class,
            CategoriaSeeder::class,
            UbicacionSeeder::class,
        ]);
    }

    public function test_solicitante_no_puede_ver_solicitud_ajena_ni_comentarios_internos(): void
    {
        $solicitanteA = User::factory()->conRol(Role::SOLICITANTE)->create();
        $solicitanteB = User::factory()->conRol(Role::SOLICITANTE)->create();
        $supervisor = User::factory()->conRol(Role::SUPERVISOR)->create();

        $solicitudA = Solicitud::factory()->create(['solicitante_id' => $solicitanteA->id]);
        $solicitudA->comentarios()->create([
            'user_id' => $supervisor->id,
            'contenido' => 'Nota interna del equipo',
            'es_interno' => true,
        ]);

        Sanctum::actingAs($solicitanteB);
        $this->getJson("/api/solicitudes/{$solicitudA->id}")->assertStatus(403);

        Sanctum::actingAs($solicitanteA);
        $respuesta = $this->getJson("/api/solicitudes/{$solicitudA->id}")->assertOk();
        $this->assertCount(0, $respuesta->json('data.comentarios'));
    }

    public function test_tecnico_no_puede_ver_solicitud_asignada_a_otro_tecnico(): void
    {
        $tecnico1 = User::factory()->conRol(Role::TECNICO)->create();
        $tecnico2 = User::factory()->conRol(Role::TECNICO)->create();

        $solicitud = Solicitud::factory()->create([
            'tecnico_id' => $tecnico1->id,
            'estado_id' => Estado::porSlug(Estado::SLUG_ASIGNADA)->id,
        ]);

        Sanctum::actingAs($tecnico2);
        $this->getJson("/api/solicitudes/{$solicitud->id}")->assertStatus(403);
    }

    public function test_rutas_administrativas_rechazan_no_administradores_y_protegen_rn09_rn10(): void
    {
        $supervisor = User::factory()->conRol(Role::SUPERVISOR)->create();
        Sanctum::actingAs($supervisor);

        $this->getJson('/api/admin/usuarios')->assertStatus(403);
        $this->getJson('/api/admin/bitacora')->assertStatus(403);
        $this->postJson('/api/admin/categorias', ['nombre' => 'Nueva'])->assertStatus(403);

        $admin = User::factory()->conRol(Role::ADMINISTRADOR)->create();
        Sanctum::actingAs($admin);

        // RN-10: No se puede desactivar el único Administrador activo
        $this->putJson("/api/admin/usuarios/{$admin->id}", ['activo' => false])
            ->assertStatus(422);

        // RN-09: No se puede desactivar técnico con solicitudes abiertas asignadas
        $tecnico = User::factory()->conRol(Role::TECNICO)->create();
        Solicitud::factory()->create([
            'tecnico_id' => $tecnico->id,
            'estado_id' => Estado::porSlug(Estado::SLUG_EN_PROCESO)->id,
        ]);

        $this->putJson("/api/admin/usuarios/{$tecnico->id}", ['activo' => false])
            ->assertStatus(422);
    }
}
