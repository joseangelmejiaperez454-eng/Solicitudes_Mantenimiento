<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Estado;
use App\Models\Prioridad;
use App\Models\Role;
use App\Models\Solicitud;
use App\Models\Ubicacion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Solicitud>
 */
class SolicitudFactory extends Factory
{
    protected $model = Solicitud::class;

    public function definition(): array
    {
        $prioridad = Prioridad::where('nombre', Prioridad::MEDIA)->first()
            ?? Prioridad::firstOrCreate(
                ['nombre' => Prioridad::MEDIA],
                ['nivel' => 2, 'horas_limite' => 72, 'activa' => true]
            );

        $estado = Estado::where('slug', Estado::SLUG_PENDIENTE)->first()
            ?? Estado::firstOrCreate(
                ['slug' => Estado::SLUG_PENDIENTE],
                ['nombre' => 'Pendiente', 'orden' => 1, 'es_final' => false]
            );

        $anio = now()->format('Y');
        $numero = str_pad((string) fake()->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT);

        return [
            'codigo' => "MNT-{$anio}-{$numero}",
            'solicitante_id' => User::factory()->conRol(Role::SOLICITANTE),
            'tecnico_id' => null,
            'registrada_por_id' => null,
            'categoria_id' => fn () => Categoria::inRandomOrder()->value('id')
                ?? Categoria::firstOrCreate(['nombre' => 'Eléctrico'], ['activa' => true])->id,
            'ubicacion_id' => fn () => Ubicacion::inRandomOrder()->value('id')
                ?? Ubicacion::firstOrCreate(['nombre' => 'Edificio Principal'], ['activa' => true])->id,
            'prioridad_id' => $prioridad->id,
            'prioridad_sugerida_id' => $prioridad->id,
            'estado_id' => $estado->id,
            'titulo' => fake()->sentence(5),
            'descripcion' => fake()->paragraph(2),
            'fecha_limite' => now()->addHours($prioridad->horas_limite),
        ];
    }
}
