<?php

namespace Tests\Feature\Rutas;

use App\Models\Departamento;
use App\Models\SolicitudCurso;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\VerifyCsrfToken;
use Tests\TestCase;

class CompatibilidadFaseDosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_las_redirecciones_legacy_preservan_parametros_y_query_string(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN);
        $jefe = $this->usuarioConRol(Role::JEFE_DEPARTAMENTO);

        $this->actingAs($admin)
            ->get('/usuario/editar/123?tab=perfil')
            ->assertRedirect('/usuarios/123/edit?tab=perfil')
            ->assertStatus(301);

        $this->actingAs($admin)
            ->get('/usuarios/datos/123?periodo=2026')
            ->assertRedirect('/usuarios/123?periodo=2026')
            ->assertStatus(301);

        $this->actingAs($admin)
            ->get('/Solicitudes?q=ventas')
            ->assertRedirect('/solicitudes?q=ventas')
            ->assertStatus(301);

        $this->actingAs($admin)
            ->get('/SolicitudCurso/123?vista=detalle')
            ->assertRedirect('/solicitudes/123?vista=detalle')
            ->assertStatus(301);

        $this->actingAs($jefe)
            ->get('/SolicitarCursos?origen=legacy')
            ->assertRedirect('/solicitudes/create?origen=legacy')
            ->assertStatus(301);

        $this->actingAs($jefe)
            ->get('/MisSolicitudes?estado=pendiente')
            ->assertRedirect('/solicitudes/propias?estado=pendiente')
            ->assertStatus(301);
    }

    public function test_las_redirecciones_legacy_de_cursos_preservan_parametros_y_query_string(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN);

        $casos = [
            ['/Cursos?periodo=2026', '/cursos?periodo=2026'],
            ['/Curso/123?tab=detalle', '/cursos/123?tab=detalle'],
            ['/CursosCursando?estado=activo', '/cursos/cursando?estado=activo'],
            ['/CursosDisponibles?area=docente', '/cursos/disponibles?area=docente'],
            ['/CursosDocente?area=docente', '/cursos/disponibles?area=docente'],
            ['/CursosTerminados?anio=2026', '/cursos/terminados?anio=2026'],
            ['/CursoTerminado/123?certificado=si', '/cursos/terminados/123?certificado=si'],
            ['/EditarCurso/123?tab=datos', '/cursos/123/edit?tab=datos'],
            ['/RegistrarCurso/123?origen=dnc', '/cursos/registrar/123?origen=dnc'],
        ];

        foreach ($casos as [$origen, $destino]) {
            $this->actingAs($admin)
                ->get($origen)
                ->assertRedirect($destino)
                ->assertStatus(301);
        }
    }

    public function test_la_uri_legacy_no_get_activa_un_usuario_real(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN);
        $usuario = User::forceCreate([
            'email' => 'usuario-legacy@example.test',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => false,
        ]);

        $this->actingAs($admin)
            ->put('/usuario/'.$usuario->id.'/Activar', ['_token' => csrf_token()])
            ->assertRedirect(route('usuarios.show', $usuario));

        $this->assertTrue((bool) $usuario->fresh()->estatus);

        $this->actingAs($admin)
            ->put('/usuario/'.$usuario->id.'/desactivar', ['_token' => csrf_token()])
            ->assertRedirect(route('usuarios.show', $usuario));

        $this->assertFalse((bool) $usuario->fresh()->estatus);
    }

    public function test_la_ruta_canonica_activar_desactivar_funciona(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN);
        $usuario = User::forceCreate([
            'email' => 'usuario-canonico@example.test',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => false,
        ]);

        $this->actingAs($admin)
            ->put(route('usuarios.activar', $usuario), ['_token' => csrf_token()])
            ->assertRedirect(route('usuarios.show', $usuario));

        $this->assertTrue((bool) $usuario->fresh()->estatus);

        $this->actingAs($admin)
            ->put(route('usuarios.desactivar', $usuario), ['_token' => csrf_token()])
            ->assertRedirect(route('usuarios.show', $usuario));

        $this->assertFalse((bool) $usuario->fresh()->estatus);
    }

    public function test_solicitudes_dnc_canonicas_y_legacy_respetan_roles(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN);
        $jefe = $this->usuarioConRol(Role::JEFE_DEPARTAMENTO);

        $departamento = Departamento::create([
            'nombre' => 'Ingenieria',
            'user_id' => $jefe->id,
        ]);

        $solicitud = SolicitudCurso::create([
            'user_id' => $jefe->id,
            'departamento_id' => $departamento->id,
            'nombre' => 'Curso de prueba',
            'prioridad' => 'Alta',
            'objetivo' => 'Validar rutas DNC',
            'instructor_propuesto' => 'Instructor prueba',
            'contacto_propuesto' => 'prueba@example.test',
            'num_participantes' => 10,
            'origen' => 'Interno',
            'requerimientos' => 'Ninguno',
        ]);

        $this->actingAs($admin)
            ->get(route('solicitudes.index'))
            ->assertOk();

        $this->assertTrue($jefe->roles->contains(fn ($rol) => Role::normalizar($rol->nombre) === Role::normalizar(Role::JEFE_DEPARTAMENTO)));

        $this->assertTrue(Route::has('solicitudes.propias.index'));

        $this->actingAs($jefe)
            ->get(route('solicitudes.show', $solicitud))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('solicitudes.negar', $solicitud))
            ->assertRedirect(route('solicitudes.index'));

        $this->assertSame(1, (int) $solicitud->fresh()->estatus);

        $this->actingAs($admin)
            ->put('/solicitud/negar/'.$solicitud->id)
            ->assertRedirect(route('solicitudes.index'));

        $this->assertSame(1, (int) $solicitud->fresh()->estatus);

        $solicitudEliminar = SolicitudCurso::create([
            'user_id' => $jefe->id,
            'departamento_id' => $departamento->id,
            'nombre' => 'Solicitud para eliminar',
            'prioridad' => 'Baja',
            'objetivo' => 'Validar DELETE legacy',
            'instructor_propuesto' => 'Instructor prueba',
            'contacto_propuesto' => 'prueba2@example.test',
            'num_participantes' => 5,
            'origen' => 'Interno',
            'requerimientos' => 'Ninguno',
        ]);

        $this->actingAs($jefe)
            ->delete('/SolicitarCursos/'.$solicitudEliminar->id)
            ->assertRedirect(route('solicitudes.propias.index'));

        $this->assertDatabaseMissing('solicitudes_curso', ['id' => $solicitudEliminar->id]);
    }

    private function usuarioConRol(string $nombreRol): User
    {
        $rol = Role::create(['nombre' => $nombreRol]);

        $usuario = User::forceCreate([
            'email' => 'ruta-'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => true,
        ]);

        $usuario->roles()->attach($rol);

        return $usuario;
    }
}
