<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Estado;
use App\Models\Prioridad;
use App\Models\Role;
use App\Models\Solicitud;
use App\Models\Ubicacion;
use App\Models\User;
use Database\Seeders\CategoriaSeeder;
use Database\Seeders\EstadoSeeder;
use Database\Seeders\PrioridadSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UbicacionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use LogicException;
use Tests\TestCase;

class FlujoEstadosTest extends TestCase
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

    public function test_flujo_completo_de_estados_y_recalculo_sla(): void
    {
        $solicitante = User::factory()->conRol(Role::SOLICITANTE)->create();
        $supervisor = User::factory()->conRol(Role::SUPERVISOR)->create();
        $tecnico = User::factory()->conRol(Role::TECNICO)->create();

        $categoria = Categoria::firstOrFail();
        $ubicacion = Ubicacion::firstOrFail();
        $prioridadCritica = Prioridad::where('nombre', Prioridad::CRITICA)->firstOrFail();

        // 1. Solicitante crea solicitud -> Pendiente, código MNT-AAAA-NNNNN
        Sanctum::actingAs($solicitante);
        $creacion = $this->postJson('/api/solicitudes', [
            'titulo' => 'Fuga de agua en baño piso 1',
            'descripcion' => 'Se presenta fuga constante debajo del lavamanos principal.',
            'categoria_id' => $categoria->id,
            'ubicacion_id' => $ubicacion->id,
        ])->assertCreated();

        $solicitudId = $creacion->json('data.id');
        $this->assertMatchesRegularExpression('/^MNT-\d{4}-\d{5}$/', $creacion->json('data.codigo'));
        $this->assertEquals(Estado::SLUG_PENDIENTE, $creacion->json('data.estado.slug'));

        // Transición inválida: Solicitante intenta pasar directo a Resuelta
        $this->patchJson("/api/solicitudes/{$solicitudId}/estado", [
            'estado' => Estado::SLUG_RESUELTA,
            'solucion' => 'Intento inválido de cierre directo sin asignación.',
        ])->assertStatus(422);

        // 2. Supervisor asigna técnico y cambia prioridad a Crítica (4h)
        Sanctum::actingAs($supervisor);
        $this->patchJson("/api/solicitudes/{$solicitudId}/asignar", [
            'tecnico_id' => $tecnico->id,
        ])->assertOk()
            ->assertJsonPath('data.estado.slug', Estado::SLUG_ASIGNADA);

        $this->patchJson("/api/solicitudes/{$solicitudId}/prioridad", [
            'prioridad_id' => $prioridadCritica->id,
            'motivo' => 'Riesgo de inundación',
        ])->assertOk()
            ->assertJsonPath('data.prioridad.nombre', Prioridad::CRITICA);

        $solicitud = Solicitud::findOrFail($solicitudId);
        $this->assertEquals(
            $solicitud->created_at->copy()->addHours(4)->format('Y-m-d H:i'),
            $solicitud->fecha_limite->format('Y-m-d H:i')
        );

        // 3. Técnico inicia, pausa, retoma y resuelve
        Sanctum::actingAs($tecnico);
        $this->patchJson("/api/solicitudes/{$solicitudId}/estado", [
            'estado' => Estado::SLUG_EN_PROCESO,
        ])->assertOk();

        $this->patchJson("/api/solicitudes/{$solicitudId}/estado", [
            'estado' => Estado::SLUG_EN_ESPERA,
            'motivo' => 'Esperando empaque de repuesto',
        ])->assertOk();

        $this->patchJson("/api/solicitudes/{$solicitudId}/estado", [
            'estado' => Estado::SLUG_EN_PROCESO,
        ])->assertOk();

        // Solución < 20 caracteres rechazada
        $this->patchJson("/api/solicitudes/{$solicitudId}/estado", [
            'estado' => Estado::SLUG_RESUELTA,
            'solucion' => 'Listo',
        ])->assertStatus(422);

        $this->patchJson("/api/solicitudes/{$solicitudId}/estado", [
            'estado' => Estado::SLUG_RESUELTA,
            'solucion' => 'Se reemplazó el empaque defectuoso y se verificó la presión.',
        ])->assertOk()
            ->assertJsonPath('data.estado.slug', Estado::SLUG_RESUELTA);

        // 4. Solicitante confirma cierre y califica
        Sanctum::actingAs($solicitante);
        $this->patchJson("/api/solicitudes/{$solicitudId}/estado", [
            'estado' => Estado::SLUG_CERRADA,
        ])->assertOk()
            ->assertJsonPath('data.estado.slug', Estado::SLUG_CERRADA);

        $this->postJson("/api/solicitudes/{$solicitudId}/calificar", [
            'calificacion' => 5,
            'comentario_calificacion' => 'Excelente y rápida atención.',
        ])->assertOk();

        // Estado final no admite cambios
        $this->patchJson("/api/solicitudes/{$solicitudId}/estado", [
            'estado' => Estado::SLUG_EN_PROCESO,
            'motivo' => 'Intento de reapertura sobre cerrada',
        ])->assertStatus(422);

        // RNF-16: Historial es inmutable
        $evento = $solicitud->historial()->firstOrFail();
        $this->expectException(LogicException::class);
        $evento->update(['nota' => 'Alterado']);
    }
}
