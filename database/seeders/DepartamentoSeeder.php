<?php

namespace Database\Seeders;

use App\Models\Departamento;
use Illuminate\Database\Seeder;

class DepartamentoSeeder extends Seeder
{
    /**
     * Catálogo base de departamentos. Es idempotente por nombre.
     */
    public function run(): void
    {
        $departamentos = [
            'Ciencias Basicas',
            'Ciencias Economico - Administrativas',
            'Sistema y computacion',
            'Industrial',
            'Ingenierias',
            'Agronomia',
        ];

        foreach ($departamentos as $nombre) {
            Departamento::firstOrCreate(['nombre' => $nombre]);
        }

        $this->command?->info('Departamentos verificados.');
    }
}
