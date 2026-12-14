<?php

namespace Tests\Feature;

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

class ReportesTest extends TestCase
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

    public function test_supervisor_puede_consultar_indicadores_y_exportar_csv_con_bom(): void
    {
        $solicitante = User::factory()->conRol(Role::SOLICITANTE)->create();
        $supervisor = User::factory()->conRol(Role::SUPERVISOR)->create();

        Solicitud::factory()->count(3)->create(['solicitante_id' => $solicitante->id]);

        Sanctum::actingAs($solicitante);
        $this->getJson('/api/reportes/indicadores')->assertStatus(403);
        $this->get('/api/reportes/exportar-csv')->assertStatus(403);

        Sanctum::actingAs($supervisor);
        $this->getJson('/api/reportes/indicadores?periodo=30d')
            ->assertOk()
            ->assertJsonStructure([
                'periodo' => ['desde', 'hasta'],
                'totales_por_estado',
                'vencidas',
                'por_categoria',
                'carga_por_tecnico',
                'tiempo_promedio_resolucion_horas',
            ]);

        $csv = $this->get('/api/reportes/exportar-csv')->assertOk();
        $contenido = $csv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenido);
        $this->assertStringContainsString('MNT-', $contenido);
    }
}
