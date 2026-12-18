<?php

namespace Database\Seeders;

use App\Models\DatoGeneral;
use App\Models\Departamento;
use App\Models\Participante;
use App\Models\Periodo;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class PruebasSeeder extends Seeder
{
    public const EMAIL = 'pruebas@tecvalles.test';

    public const PASSWORD = 'password';

    /**
     * Datos mínimos y deterministas para pruebas. Nunca se mezcla con
     * DemoSeeder y requiere explícitamente APP_ENV=testing.
     */
    public function run(): void
    {
        if (! app()->environment('testing')) {
            throw new RuntimeException('PruebasSeeder solo puede ejecutarse en APP_ENV=testing.');
        }

        $this->call([
            DepartamentoSeeder::class,
            PeriodoSeeder::class,
            RoleSeeder::class,
        ]);

        $departamento = Departamento::where('nombre', 'Ciencias Basicas')->firstOrFail();
        Periodo::firstOrCreate(
            ['periodo' => 'PERIODO DE PRUEBAS 2026'],
            ['anio' => 2026, 'trimestre' => 1]
        );

        $usuario = User::firstOrCreate(
            ['email' => self::EMAIL],
            [
                'password' => Hash::make(self::PASSWORD),
                'tipo' => 1,
                'estatus' => true,
            ]
        );

        $rolAdmin = Role::where('nombre', Role::ADMIN)->firstOrFail();
        $usuario->roles()->syncWithoutDetaching([$rolAdmin->id]);

        DatoGeneral::firstOrCreate(
            ['user_id' => $usuario->id],
            [
                'departamento_id' => $departamento->id,
                'nombre' => 'Usuario',
                'apellido_paterno' => 'Pruebas',
            ]
        );

        Participante::firstOrCreate(
            ['user_id' => $usuario->id],
            [
                'plantel' => 'TecNM - Pruebas',
                'horas' => '0',
                'puesto' => 'Pruebas',
            ]
        );

        $this->command?->info('Datos mínimos de pruebas verificados.');
    }
}
