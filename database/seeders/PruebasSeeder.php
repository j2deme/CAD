<?php

namespace Database\Seeders;

use App\Models\DatoGeneral;
use App\Models\Departamento;
use App\Models\Participante;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Database\Seeders\Support\CapacitacionDeEjemplo;
use RuntimeException;

class PruebasSeeder extends Seeder
{
    public const EMAIL = 'pruebas@tecvalles.test';

    public const PASSWORD = 'password';

    /**
     * Instala la cuenta técnica de pruebas y el escenario operativo determinista.
     * Se mantiene separado de DemoSeeder y requiere APP_ENV=testing.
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
                'puesto' => 'Administración de pruebas',
            ]
        );

        CapacitacionDeEjemplo::sembrar('pruebas', self::PASSWORD);

        $this->command?->info('Escenario determinista de capacitación creado para pruebas.');
    }
}
