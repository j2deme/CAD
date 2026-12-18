<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos mínimos para que una instalación desde cero quede operativa.
     *
     * Los datos de demostración se ejecutan aparte con DemoSeeder (solo local)
     * y los datos deterministas de pruebas con PruebasSeeder (solo testing).
     */
    public function run(): void
    {
        $this->call([
            DepartamentoSeeder::class,
            PeriodoSeeder::class,
            RoleSeeder::class,
            UserSeeder::class,
            InitialSeeder::class,
            UserRoleSeeder::class,
        ]);
    }
}
