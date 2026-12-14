<?php

namespace Database\Seeders;

use App\Models\Ubicacion;
use Illuminate\Database\Seeder;

class UbicacionSeeder extends Seeder
{
    public function run(): void
    {
        $edificioA = Ubicacion::firstOrCreate(
            ['nombre' => 'Edificio Principal', 'parent_id' => null],
            ['activa' => true]
        );

        $piso1 = Ubicacion::firstOrCreate(
            ['nombre' => 'Piso 1', 'parent_id' => $edificioA->id],
            ['activa' => true]
        );

        $piso2 = Ubicacion::firstOrCreate(
            ['nombre' => 'Piso 2', 'parent_id' => $edificioA->id],
            ['activa' => true]
        );

        foreach (['Recepción', 'Sala de Juntas 101', 'Cafetería'] as $sala) {
            Ubicacion::firstOrCreate(
                ['nombre' => $sala, 'parent_id' => $piso1->id],
                ['activa' => true]
            );
        }

        foreach (['Oficinas Administrativas', 'Cuarto Técnico', 'Auditorio'] as $sala) {
            Ubicacion::firstOrCreate(
                ['nombre' => $sala, 'parent_id' => $piso2->id],
                ['activa' => true]
            );
        }

        $sedeNorte = Ubicacion::firstOrCreate(
            ['nombre' => 'Sede Norte', 'parent_id' => null],
            ['activa' => true]
        );

        Ubicacion::firstOrCreate(
            ['nombre' => 'Bodega General', 'parent_id' => $sedeNorte->id],
            ['activa' => true]
        );
    }
}
