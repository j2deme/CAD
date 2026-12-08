<?php

namespace Tests\Feature\Rutas;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Los alias legacy conservan URI y método, pero deben aplicar el mismo
 * control de acceso que su ruta vigente. Estas pruebas impiden que un alias
 * vuelva a quedar abierto a cualquier usuario autenticado.
 */
class AutorizacionAliasLegacyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Alias anterior => ruta vigente que atiende la misma acción.
     */
    private const ALIAS = [
        'legacy.usuarios.edit' => 'usuarios.edit',
        'legacy.usuarios.show' => 'usuarios.show',
        'legacy.usuarios.activar' => 'usuarios.activar',
        'legacy.usuarios.desactivar' => 'usuarios.desactivar',
        'legacy.solicitudes.index' => 'solicitudes.index',
        'legacy.solicitudes.show' => 'solicitudes.show',
        'legacy.solicitudes.create' => 'solicitudes.create',
        'legacy.solicitudes.propias' => 'solicitudes.propias.index',
        'legacy.solicitudes.negar' => 'solicitudes.negar',
        'legacy.solicitudes.destroy' => 'solicitudes.destroy',
        'legacy.cursos.index' => 'cursos.index',
        'legacy.cursos.show' => 'cursos.show',
        'legacy.cursos.cursando' => 'cursos.cursando.index',
        'legacy.cursos.disponibles' => 'cursos.disponibles.index',
        'legacy.cursos.docente' => 'cursos.disponibles.index',
        'legacy.cursos.terminados' => 'cursos.terminados.index',
        'legacy.cursos.terminados.show' => 'cursos.terminados.show',
        'legacy.cursos.edit' => 'cursos.edit',
        'legacy.cursos.create' => 'cursos.create',
        'legacy.cursos.store' => 'cursos.store',
        'legacy.cursos.update' => 'cursos.update',
        'legacy.cursos.terminar' => 'cursos.terminar',
        'legacy.cursos.iniciar' => 'cursos.iniciar',
        'legacy.cursos.destroy' => 'cursos.destroy',
        'legacy.inscripciones.store' => 'inscripciones.store',
        'legacy.inscripciones.destroy' => 'inscripciones.destroy',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_los_alias_legacy_aplican_el_mismo_acceso_que_su_ruta_vigente(): void
    {
        foreach (self::ALIAS as $alias => $canonica) {
            $rutaAlias = Route::getRoutes()->getByName($alias);
            $rutaCanonica = Route::getRoutes()->getByName($canonica);

            $this->assertNotNull($rutaAlias, "Falta el alias '{$alias}'.");
            $this->assertNotNull($rutaCanonica, "Falta la ruta vigente '{$canonica}'.");

            $this->assertContains(
                'auth',
                $rutaAlias->gatherMiddleware(),
                "El alias '{$alias}' no exige una sesión autenticada."
            );

            $this->assertSame(
                $this->rolesDe($rutaCanonica),
                $this->rolesDe($rutaAlias),
                "El alias '{$alias}' no aplica los mismos roles que '{$canonica}'."
            );
        }
    }

    public function test_un_usuario_sin_rol_administrativo_no_accede_a_los_alias_restringidos(): void
    {
        $instructor = $this->usuarioConRol(Role::INSTRUCTOR);

        foreach (self::ALIAS as $alias => $canonica) {
            $ruta = Route::getRoutes()->getByName($alias);

            if ($this->rolesDe($ruta) === null) {
                continue;
            }

            $metodo = $ruta->methods()[0];
            $uri = '/'.preg_replace('/\{[^}]+\}/', '999999', $ruta->uri());

            $this->actingAs($instructor)
                ->call($metodo, $uri)
                ->assertRedirect(route('inicio'));
        }
    }

    public function test_los_alias_de_consulta_propia_siguen_abiertos_a_cualquier_sesion(): void
    {
        $instructor = $this->usuarioConRol(Role::INSTRUCTOR);

        $casos = [
            ['/CursosCursando', '/cursos/cursando'],
            ['/CursosDisponibles?area=docente', '/cursos/disponibles?area=docente'],
            ['/CursosDocente', '/cursos/disponibles'],
            ['/CursosTerminados', '/cursos/terminados'],
            ['/CursoTerminado/15', '/cursos/terminados/15'],
        ];

        foreach ($casos as [$origen, $destino]) {
            $this->actingAs($instructor)
                ->get($origen)
                ->assertRedirect($destino)
                ->assertStatus(301);
        }
    }

    public function test_una_jefatura_conserva_los_alias_de_solicitudes(): void
    {
        $jefe = $this->usuarioConRol(Role::JEFE_DEPARTAMENTO);

        $this->actingAs($jefe)
            ->get('/SolicitarCursos?origen=legacy')
            ->assertRedirect('/solicitudes/create?origen=legacy')
            ->assertStatus(301);

        $this->actingAs($jefe)
            ->get('/MisSolicitudes?estado=pendiente')
            ->assertRedirect('/solicitudes/propias?estado=pendiente')
            ->assertStatus(301);
    }

    /**
     * Devuelve el conjunto normalizado de roles exigidos por la ruta o null
     * cuando solo exige sesión autenticada.
     */
    private function rolesDe(\Illuminate\Routing\Route $ruta): ?array
    {
        $roles = null;

        foreach ($ruta->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && str_starts_with($middleware, 'role:')) {
                $roles = array_map(
                    fn ($rol) => Role::normalizar($rol),
                    explode(',', substr($middleware, strlen('role:')))
                );
            }
        }

        if ($roles === null) {
            return null;
        }

        sort($roles);

        return array_values(array_unique($roles));
    }

    private function usuarioConRol(string $nombreRol): User
    {
        $rol = Role::firstOrCreate(['nombre' => $nombreRol]);

        $usuario = User::forceCreate([
            'email' => 'alias-'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => true,
        ]);

        $usuario->roles()->attach($rol);

        return $usuario;
    }
}
