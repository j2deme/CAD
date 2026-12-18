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

class RutasCanonicasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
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

    public function test_solicitudes_canonicas_respetan_roles_y_permiten_negar_y_eliminar(): void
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

        $solicitudEliminar = SolicitudCurso::create([
            'user_id' => $jefe->id,
            'departamento_id' => $departamento->id,
            'nombre' => 'Solicitud para eliminar',
            'prioridad' => 'Baja',
            'objetivo' => 'Validar DELETE canónico',
            'instructor_propuesto' => 'Instructor prueba',
            'contacto_propuesto' => 'prueba2@example.test',
            'num_participantes' => 5,
            'origen' => 'Interno',
            'requerimientos' => 'Ninguno',
        ]);

        $this->actingAs($jefe)
            ->delete(route('solicitudes.destroy', $solicitudEliminar))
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
