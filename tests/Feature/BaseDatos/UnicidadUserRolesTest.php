<?php

namespace Tests\Feature\BaseDatos;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Departamento;
use App\Models\Role;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

/**
 * Guardarraíl de unicidad de la asignación de roles.
 *
 * Una cuenta no puede acumular el mismo rol dos veces. La migración no borra
 * datos: si encuentra pares repetidos, aborta y los informa.
 */
class UnicidadUserRolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_existe_el_indice_unico_por_cuenta_y_rol(): void
    {
        $this->assertTrue(
            $this->indiceUnicoExiste('user_roles', 'user_roles_user_id_role_id_unique'),
            'Falta el índice único de asignaciones de rol'
        );
    }

    public function test_no_se_puede_repetir_el_mismo_rol_en_una_cuenta(): void
    {
        $rol = Role::create(['nombre' => 'rol-unico']);
        $usuario = $this->usuario();

        $this->asignar($usuario, $rol);

        $this->expectException(QueryException::class);

        $this->asignar($usuario, $rol);
    }

    public function test_sync_without_detaching_colapsa_roles_repetidos(): void
    {
        $rol = Role::create(['nombre' => 'rol-colapsado']);
        $usuario = $this->usuario();

        $usuario->roles()->syncWithoutDetaching([$rol->id, $rol->id]);

        $this->assertSame(1, DB::table('user_roles')
            ->where('user_id', $usuario->id)
            ->where('role_id', $rol->id)
            ->count());
    }

    public function test_el_registro_guarda_una_sola_asignacion_por_rol_repetido(): void
    {
        $adminRol = Role::create(['nombre' => Role::ADMIN]);
        $instructorRol = Role::create(['nombre' => Role::INSTRUCTOR]);
        $departamento = Departamento::create(['nombre' => 'Departamento de prueba']);

        $admin = $this->usuario();
        $admin->roles()->attach($adminRol);

        $response = $this->actingAs($admin)->post(route('usuarios.store'), [
            'nombre' => 'Persona',
            'apellidoP' => 'Prueba',
            'apellidoM' => 'Registro',
            'email' => 'registro-duplicado@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'departamento' => $departamento->id,
            'roles' => [$instructorRol->id, $instructorRol->id],
            'tipo_usuario' => 1,
            'plantel' => 'Plantel',
            'puesto' => 'Puesto',
            'horas_nombramiento' => 20,
        ]);

        $response->assertRedirect(RouteServiceProvider::HOME);

        $creado = User::where('email', 'registro-duplicado@example.test')->firstOrFail();

        $this->assertSame(1, DB::table('user_roles')
            ->where('user_id', $creado->id)
            ->where('role_id', $instructorRol->id)
            ->count());
    }

    public function test_la_migracion_aborta_si_encuentra_pares_repetidos(): void
    {
        $rol = Role::create(['nombre' => 'rol-previo']);
        $usuario = $this->usuario();

        if (DB::getDriverName() !== 'sqlite') {
            $indices = collect(DB::select('SHOW INDEX FROM user_roles'))->pluck('Key_name');

            if (! $indices->contains('user_roles_user_id_foreign')) {
                Schema::table('user_roles', function (Blueprint $table) {
                    $table->index('user_id', 'user_roles_user_id_foreign');
                });
            }
        }

        Schema::table('user_roles', function (Blueprint $table) {
            $table->dropUnique('user_roles_user_id_role_id_unique');
        });

        DB::table('user_roles')->insert([
            ['user_id' => $usuario->id, 'role_id' => $rol->id, 'created_at' => now(), 'updated_at' => now()],
            ['user_id' => $usuario->id, 'role_id' => $rol->id, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $migracion = require database_path('migrations/2026_12_09_000000_add_unique_pair_to_user_roles.php');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('existen asignaciones repetidas');

        $migracion->up();
    }

    private function asignar(User $usuario, Role $rol): void
    {
        DB::table('user_roles')->insert([
            'user_id' => $usuario->id,
            'role_id' => $rol->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function indiceUnicoExiste(string $tabla, string $indice): bool
    {
        $conexion = DB::connection();

        if ($conexion->getDriverName() === 'sqlite') {
            $fila = $conexion->selectOne(
                "select name from sqlite_master where type = 'index' and tbl_name = ? and name = ? and sql like 'CREATE UNIQUE INDEX%'",
                [$tabla, $indice]
            );

            return $fila !== null;
        }

        $fila = $conexion->selectOne(
            'select index_name from information_schema.statistics where table_schema = database() and table_name = ? and index_name = ? and non_unique = 0 limit 1',
            [$tabla, $indice]
        );

        return $fila !== null;
    }

    private function usuario(): User
    {
        return User::forceCreate([
            'email' => 'usuario-'.uniqid().'@example.test',
            'nombre' => 'Usuario de prueba',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);
    }
}
