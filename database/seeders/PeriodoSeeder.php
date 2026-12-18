<?php

namespace Database\Seeders;

use App\Models\Periodo;
use Illuminate\Database\Seeder;

class PeriodoSeeder extends Seeder
{
    /**
     * Catálogo base de periodos. Es idempotente por nombre de periodo.
     */
    public function run(): void
    {
        $periodos = [
            ['periodo' => 'AGOSTO-DICIEMBRE 2023', 'anio' => 2023, 'trimestre' => 3],
            ['periodo' => 'ENERO-JULIO 2024', 'anio' => 2024, 'trimestre' => 1],
            ['periodo' => 'AGOSTO-DICIEMBRE 2024', 'anio' => 2024, 'trimestre' => 3],
        ];

        foreach ($periodos as $periodo) {
            Periodo::firstOrCreate(
                ['periodo' => $periodo['periodo']],
                ['anio' => $periodo['anio'], 'trimestre' => $periodo['trimestre']]
            );
        }

        $this->command?->info('Periodos verificados.');
    }
}
