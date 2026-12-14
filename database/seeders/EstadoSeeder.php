<?php

namespace Database\Seeders;

use App\Models\Estado;
use Illuminate\Database\Seeder;

class EstadoSeeder extends Seeder
{
    public function run(): void
    {
        $estados = [
            ['nombre' => 'Pendiente', 'slug' => Estado::SLUG_PENDIENTE, 'orden' => 1, 'es_final' => false],
            ['nombre' => 'Asignada', 'slug' => Estado::SLUG_ASIGNADA, 'orden' => 2, 'es_final' => false],
            ['nombre' => 'En proceso', 'slug' => Estado::SLUG_EN_PROCESO, 'orden' => 3, 'es_final' => false],
            ['nombre' => 'En espera', 'slug' => Estado::SLUG_EN_ESPERA, 'orden' => 4, 'es_final' => false],
            ['nombre' => 'Resuelta', 'slug' => Estado::SLUG_RESUELTA, 'orden' => 5, 'es_final' => false],
            ['nombre' => 'Cerrada', 'slug' => Estado::SLUG_CERRADA, 'orden' => 6, 'es_final' => true],
            ['nombre' => 'Cancelada', 'slug' => Estado::SLUG_CANCELADA, 'orden' => 7, 'es_final' => true],
        ];

        foreach ($estados as $estado) {
            Estado::updateOrCreate(
                ['slug' => $estado['slug']],
                $estado
            );
        }
    }
}
