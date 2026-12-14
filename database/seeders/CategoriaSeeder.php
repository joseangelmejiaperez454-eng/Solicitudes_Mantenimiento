<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            'Eléctrico',
            'Plomería',
            'Aire acondicionado',
            'Carpintería y cerrajería',
            'Redes y comunicaciones',
            'Infraestructura y obra civil',
            'Mobiliario',
        ];

        foreach ($categorias as $nombre) {
            Categoria::firstOrCreate(
                ['nombre' => $nombre],
                ['activa' => true]
            );
        }
    }
}
