<?php

namespace Database\Seeders;

use Database\Seeders\Support\CapacitacionDeEjemplo;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public const PASSWORD = 'Demo-CAD-2026!';

    /**
     * Prepara un escenario integral, ficticio y representativo para revisión
     * humana en desarrollo local. No importa personas del Excel de muestra.
     * Ejecutar explícitamente con: php artisan db:seed --class=DemoSeeder
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('DemoSeeder solo puede ejecutarse en APP_ENV=local.');
        }

        $this->call(RoleSeeder::class);
        $escenario = CapacitacionDeEjemplo::sembrar('demo', self::PASSWORD);

        $this->command?->info(sprintf(
            'Escenario ficticio de capacitación preparado: %d cursos, %d participantes y solicitudes DNC con distintos estados. Cuentas @example.test; contraseña: %s.',
            count($escenario['cursos']),
            count($escenario['participantes']),
            self::PASSWORD
        ));
    }
}
