<?php

namespace Tests\Feature\BaseDatos;

use App\Models\DatoGeneral;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

/**
 * Guardarraíl del nombre de la cuenta.
 *
 * El nombre canónico vive en datos_generales; users.nombre se retiró con un
 * preflight que impide perder información.
 */
class NombreCuentaTest extends TestCase
{
    use RefreshDatabase;

    private function migracion()
    {
        return require database_path('migrations/2026_12_09_000100_remove_nombre_from_users_table.php');
    }

    public function test_la_columna_duplicada_ya_no_existe(): void
    {
        $this->assertFalse(Schema::hasColumn('users', 'nombre'));
    }

    public function test_la_reversion_restaura_la_columna_y_el_nombre(): void
    {
        $usuario = $this->usuario();
        DatoGeneral::create([
            'user_id' => $usuario->id,
            'nombre' => 'Ana',
            'apellido_paterno' => 'López',
        ]);

        $migracion = $this->migracion();
        $migracion->down();

        $this->assertTrue(Schema::hasColumn('users', 'nombre'));
        $this->assertSame('Ana', DB::table('users')->where('id', $usuario->id)->value('nombre'));

        $migracion->up();

        $this->assertFalse(Schema::hasColumn('users', 'nombre'));
    }

    public function test_la_migracion_copia_el_nombre_a_datos_generales_si_esta_vacio(): void
    {
        $migracion = $this->migracion();
        $migracion->down();

        $usuario = User::forceCreate([
            'email' => 'nombre-'.uniqid().'@example.test',
            'nombre' => 'Carlos',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);

        DatoGeneral::create([
            'user_id' => $usuario->id,
            'nombre' => '',
            'apellido_paterno' => 'Pérez',
        ]);

        $migracion->up();

        $this->assertSame(
            'Carlos',
            DB::table('datos_generales')->where('user_id', $usuario->id)->value('nombre')
        );
        $this->assertFalse(Schema::hasColumn('users', 'nombre'));
    }

    public function test_la_migracion_aborta_si_hay_nombre_sin_datos_generales(): void
    {
        $migracion = $this->migracion();
        $migracion->down();

        User::forceCreate([
            'email' => 'sin-datos-'.uniqid().'@example.test',
            'nombre' => 'Sin datos generales',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('sin datos_generales');

        $migracion->up();
    }

    private function usuario(): User
    {
        return User::forceCreate([
            'email' => 'cuenta-'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);
    }
}
