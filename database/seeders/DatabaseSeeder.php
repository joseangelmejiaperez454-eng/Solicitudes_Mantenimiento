<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            EstadoSeeder::class,
            PrioridadSeeder::class,
            CategoriaSeeder::class,
            UbicacionSeeder::class,
            UserSeeder::class,
        ]);
    }
}
