<?php

namespace Tests\Feature\BaseDatos;

use App\Models\DatoGeneral;
use App\Models\Departamento;
use App\Models\Participante;
use App\Models\Periodo;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\PruebasSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class InstalacionSeedersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['instalacion.admin_email' => 'admin@example.test', 'instalacion.admin_password' => 'Clave-inicial-prueba-2026']);
    }

    public function test_instalacion_limpia_crea_cuenta_administrativa_y_datos_generales(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@example.test')->firstOrFail();

        $this->assertTrue(Hash::check('Clave-inicial-prueba-2026', $admin->password));
        $this->assertTrue($admin->roles()->where('nombre', Role::ADMIN)->exists());
        $this->assertTrue($admin->datoGeneral()->exists());
        $this->assertSame('admin', $admin->datoGeneral->nombre);
        $this->assertNotNull($admin->datoGeneral->departamento_id);
        $this->assertSame('Ciencias Basicas', $admin->datoGeneral->departamento->nombre);
        $this->assertTrue($admin->participante()->exists());
    }

    public function test_instalacion_rechaza_credenciales_ausentes(): void
    {
        config(['instalacion.admin_password' => null]);
        try {
            $this->seed(DatabaseSeeder::class);
            $this->fail('La instalación no debe crear una contraseña predeterminada.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('INITIAL_ADMIN_PASSWORD', $exception->getMessage());
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_instalacion_no_promueve_una_cuenta_existente(): void
    {
        $usuario = User::factory()->create(['email' => 'admin@example.test']);
        try {
            $this->seed(DatabaseSeeder::class);
            $this->fail('Una cuenta existente sin rol admin no debe recibir privilegios automáticamente.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('sin rol admin', $exception->getMessage());
        }
        $this->assertFalse($usuario->roles()->where('nombre', Role::ADMIN)->exists());
    }

    public function test_repetir_siembra_no_sobrescribe_contrasena_existente(): void
    {
        $this->seed(DatabaseSeeder::class);
        $usuario = User::where('email', 'admin@example.test')->firstOrFail();
        $hash = $usuario->password;
        config(['instalacion.admin_password' => 'Otra-clave-distinta-2026']);
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($hash, $usuario->fresh()->password);
        $this->assertTrue(Hash::check('Clave-inicial-prueba-2026', $usuario->fresh()->password));
    }

    public function test_seeder_principal_es_idempotente(): void
    {
        $this->seed(DatabaseSeeder::class);

        $conteos = $this->conteosInstalacion();

        $this->assertGreaterThan(0, $conteos['users']);
        $this->assertGreaterThan(0, $conteos['roles']);
        $this->assertGreaterThan(0, $conteos['departamentos']);
        $this->assertGreaterThan(0, $conteos['periodos']);
        $this->assertGreaterThan(0, $conteos['datos_generales']);
        $this->assertGreaterThan(0, $conteos['participantes']);
        $this->assertGreaterThan(0, $conteos['user_roles']);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($conteos, $this->conteosInstalacion());
    }

    public function test_seeder_principal_no_carga_datos_demostrativos(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseMissing('users', ['email' => 'participante.demo@tecvalles.mx']);
        $this->assertDatabaseMissing('users', ['email' => 'instructor.demo@tecvalles.mx']);
        $this->assertSame(0, User::where('email', 'like', '%demo%')->count());
        $this->assertSame(0, DatoGeneral::where('nombre', 'like', '%demo%')->count());
        $this->assertDatabaseCount('cursos', 0);
        $this->assertDatabaseCount('diplomados', 0);
        $this->assertDatabaseCount('capacitaciones_externas', 0);
    }

    public function test_seeder_de_pruebas_crea_datos_deterministas_y_no_es_demo(): void
    {
        $this->seed(PruebasSeeder::class);

        $usuario = User::where('email', PruebasSeeder::EMAIL)->firstOrFail();

        $this->assertTrue(Hash::check(PruebasSeeder::PASSWORD, $usuario->password));
        $this->assertTrue($usuario->roles()->where('nombre', Role::ADMIN)->exists());
        $this->assertTrue($usuario->datoGeneral()->exists());
        $this->assertTrue($usuario->participante()->exists());
        $this->assertDatabaseHas('cursos', [
            'nombre' => 'Estrategias Innovadoras para la Enseñanza de la Ingeniería en el TecNM',
            'estatus' => 0,
        ]);
        $this->assertDatabaseHas('solicitudes_curso', [
            'nombre' => 'Inducción a la práctica docente',
            'estatus' => 0,
        ]);
        $this->assertDatabaseHas('solicitudes_curso', [
            'nombre' => 'Coaching Docente',
            'estatus' => 1,
        ]);
        $this->assertDatabaseHas('capacitaciones_externas', [
            'nombre_capacitacion' => 'Protege tu Identidad Digital',
            'estado' => 'validado',
            'folio' => 'TNM-169-09-2025/903',
        ]);
        $this->assertSame(0, User::where('email', 'like', '%demo%')->count());
        $this->assertSame(6, User::count());
        $this->assertSame(2, DB::table('cursos')->where('numero_registro', 'like', '09-20%')->count());
        $jefatura = User::where('email', 'jefatura.pruebas@example.test')->firstOrFail();
        $this->assertSame(4, DB::table('solicitudes_curso')->where('user_id', $jefatura->id)->count());

        $conteos = $this->conteosInstalacion();
        $this->seed(PruebasSeeder::class);
        $this->assertSame($conteos, $this->conteosInstalacion());
    }

    public function test_seeder_de_pruebas_rechaza_ejecucion_fuera_de_testing(): void
    {
        $ambienteOriginal = app()->environment();
        app()->detectEnvironment(fn () => 'local');

        try {
            $this->seed(PruebasSeeder::class);
            $this->fail('PruebasSeeder debió rechazar un entorno distinto de testing.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('APP_ENV=testing', $e->getMessage());
        } finally {
            app()->detectEnvironment(fn () => $ambienteOriginal);
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_escenario_demo_es_coherente_idempotente_y_usa_cuentas_ficticias(): void
    {
        $ambienteOriginal = app()->environment();
        app()->detectEnvironment(fn () => 'local');

        try {
            $this->seed(DemoSeeder::class);
            $conteos = $this->conteosInstalacion();

            $this->assertDatabaseHas('cursos', [
                'nombre' => 'Diseño de actividades para el pensamiento crítico en entornos mixtos',
                'estatus' => 0,
            ]);
            $this->assertDatabaseHas('solicitudes_curso', [
                'nombre' => 'Inducción a la práctica docente',
                'estatus' => 0,
            ]);
            $this->assertDatabaseHas('capacitaciones_externas', [
                'nombre_capacitacion' => 'Protege tu Identidad Digital',
                'estado' => 'validado',
            ]);
            $this->assertDatabaseHas('capacitaciones_externas', [
                'nombre_capacitacion' => 'Cadena de Valor de Litio',
                'tipo_capacitacion' => 'diplomado',
                'folio' => 'TNM-169-09-2025/904',
            ]);
            $this->assertDatabaseHas('diplomados', [
                'nombre' => 'Formación en Economía Social y Solidaria (ejemplo)',
                'tipo' => 'Interno',
                'clase' => 'Docente',
            ]);
            $this->assertSame(5, User::count());
            $this->assertSame(5, User::where('email', 'like', '%@example.test')->count());

            $this->seed(DemoSeeder::class);
            $this->assertSame($conteos, $this->conteosInstalacion());
        } finally {
            app()->detectEnvironment(fn () => $ambienteOriginal);
        }
    }

    public function test_seeder_demo_solo_se_ejecuta_en_local(): void
    {
        try {
            $this->seed(DemoSeeder::class);
            $this->fail('DemoSeeder debió rechazar el entorno de pruebas.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('APP_ENV=local', $e->getMessage());
        }

        $this->assertDatabaseCount('users', 0);
    }

    private function conteosInstalacion(): array
    {
        return [
            'users' => User::count(),
            'roles' => Role::count(),
            'departamentos' => Departamento::count(),
            'periodos' => Periodo::count(),
            'datos_generales' => DatoGeneral::count(),
            'participantes' => Participante::count(),
            'user_roles' => UserRole::count(),
            'cursos' => DB::table('cursos')->count(),
            'curso_participante' => DB::table('curso_participante')->count(),
            'solicitudes_curso' => DB::table('solicitudes_curso')->count(),
            'capacitaciones_externas' => DB::table('capacitaciones_externas')->count(),
            'diplomados' => DB::table('diplomados')->count(),
            'modulos' => DB::table('modulos')->count(),
            'diplomado_participante' => DB::table('diplomado_participante')->count(),
        ];
    }
}
