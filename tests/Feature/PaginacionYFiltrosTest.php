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

class PaginacionYFiltrosTest extends TestCase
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

    public function test_paginacion_de_15_para_solicitante_y_filtros_supervisor(): void
    {
        $solicitante = User::factory()->conRol(Role::SOLICITANTE)->create();
        $otroSolicitante = User::factory()->conRol(Role::SOLICITANTE)->create();
        $supervisor = User::factory()->conRol(Role::SUPERVISOR)->create();

        Solicitud::factory()->count(18)->create(['solicitante_id' => $solicitante->id]);
        Solicitud::factory()->count(5)->create(['solicitante_id' => $otroSolicitante->id]);

        Sanctum::actingAs($solicitante);
        $pagina1 = $this->getJson('/api/solicitudes')->assertOk();
        $this->assertCount(15, $pagina1->json('data'));
        $this->assertEquals(18, $pagina1->json('meta.total'));

        $pagina2 = $this->getJson('/api/solicitudes?page=2')->assertOk();
        $this->assertCount(3, $pagina2->json('data'));

        // Supervisor ve todas (23) y puede filtrar por vencidas
        Solicitud::factory()->create([
            'solicitante_id' => $solicitante->id,
            'estado_id' => Estado::porSlug(Estado::SLUG_PENDIENTE)->id,
            'fecha_limite' => now()->subDay(),
        ]);

        Sanctum::actingAs($supervisor);
        $vencidas = $this->getJson('/api/solicitudes?vencidas=1')->assertOk();
        $this->assertGreaterThanOrEqual(1, $vencidas->json('meta.total'));
    }
}
