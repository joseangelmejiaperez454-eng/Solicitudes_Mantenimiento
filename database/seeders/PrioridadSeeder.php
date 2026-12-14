<?php

namespace Database\Seeders;

use App\Models\Prioridad;
use Illuminate\Database\Seeder;

class PrioridadSeeder extends Seeder
{
    public function run(): void
    {
        $prioridades = [
            ['nombre' => Prioridad::BAJA, 'nivel' => 1, 'horas_limite' => 120, 'activa' => true],
            ['nombre' => Prioridad::MEDIA, 'nivel' => 2, 'horas_limite' => 72, 'activa' => true],
            ['nombre' => Prioridad::ALTA, 'nivel' => 3, 'horas_limite' => 24, 'activa' => true],
            ['nombre' => Prioridad::CRITICA, 'nivel' => 4, 'horas_limite' => 4, 'activa' => true],
        ];

        foreach ($prioridades as $prioridad) {
            Prioridad::updateOrCreate(
                ['nombre' => $prioridad['nombre']],
                $prioridad
            );
        }
    }
}
