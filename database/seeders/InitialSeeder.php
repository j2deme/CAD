<?php

namespace Database\Seeders;

use App\Models\DatoGeneral;
use App\Models\Departamento;
use App\Models\Participante;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class InitialSeeder extends Seeder
{
    /**
     * Completa el perfil inicial de la cuenta administrativa (datos generales
     * y perfil de participante) de forma idempotente.
     */
    public function run(): void
    {
        $admin = User::where('email', UserSeeder::adminEmail())->first();

        if (! $admin) {
            throw new RuntimeException(
                'Ejecuta UserSeeder antes de InitialSeeder.'
            );
        }

        $departamento = Departamento::where('nombre', 'Ciencias Basicas')->first()
            ?? Departamento::orderBy('id')->first();

        DatoGeneral::firstOrCreate(
            ['user_id' => $admin->id],
            [
                'departamento_id' => $departamento?->id,
                'nombre' => 'admin',
                'apellido_paterno' => 'CAD',
            ]
        );

        Participante::firstOrCreate(
            ['user_id' => $admin->id],
            [
                'plantel' => '.',
                'horas' => '0',
                'puesto' => 'admin',
            ]
        );

        $this->command?->info('Perfil inicial de la cuenta administrativa verificado.');
    }
}
