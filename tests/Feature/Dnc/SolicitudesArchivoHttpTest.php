<?php

namespace Tests\Feature\Dnc;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Departamento;
use App\Models\Role;
use App\Models\SolicitudCurso;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SolicitudesArchivoHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(VerifyCsrfToken::class);
        $this->withoutVite();
    }

    public function test_una_jefatura_elimina_fisicamente_su_solicitud_pendiente(): void
    {
        $jefe = $this->usuarioConRol(Role::JEFE_DEPARTAMENTO);
        $solicitud = $this->crearSolicitud($jefe, 0);

        $this->actingAs($jefe)
            ->delete(route('solicitudes.destroy', $solicitud->id))
            ->assertRedirect(route('solicitudes.propias.index'))
            ->assertSessionHas('success', 'Solicitud eliminada definitivamente.');

        $this->assertDatabaseMissing('solicitudes_curso', ['id' => $solicitud->id]);
        $this->assertNull(SolicitudCurso::withTrashed()->find($solicitud->id));
    }

    public function test_una_jefatura_archiva_logicamente_su_solicitud_negada(): void
    {
        $jefe = $this->usuarioConRol(Role::JEFE_DEPARTAMENTO);
        $solicitud = $this->crearSolicitud($jefe, 1);

        $this->actingAs($jefe)
            ->delete(route('solicitudes.destroy', $solicitud->id))
            ->assertRedirect(route('solicitudes.propias.index'))
            ->assertSessionHas('success', 'Solicitud archivada.');

        $this->assertSoftDeleted('solicitudes_curso', ['id' => $solicitud->id]);
        $this->assertNotNull(SolicitudCurso::withTrashed()->find($solicitud->id));
    }

    public function test_una_solicitud_resuelta_no_puede_negarse_de_nuevo(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN);
        $jefe = $this->usuarioConRol(Role::JEFE_DEPARTAMENTO);
        $solicitud = $this->crearSolicitud($jefe, 2);

        $this->actingAs($admin)
            ->put(route('solicitudes.negar', $solicitud->id))
            ->assertRedirect(route('solicitudes.index'))
            ->assertSessionHas('error', 'Solo se puede negar una solicitud DNC pendiente.');

        $this->assertSame(2, (int) $solicitud->fresh()->estatus);
    }

    public function test_una_solicitud_aceptada_no_se_puede_retirar(): void
    {
        $jefe = $this->usuarioConRol(Role::JEFE_DEPARTAMENTO);
        $solicitud = $this->crearSolicitud($jefe, 2);

        $this->actingAs($jefe)
            ->delete(route('solicitudes.destroy', $solicitud->id))
            ->assertRedirect(route('solicitudes.propias.index'))
            ->assertSessionHas('error', 'No se puede retirar una solicitud aceptada.');

        $this->assertNotSoftDeleted('solicitudes_curso', ['id' => $solicitud->id]);
        $this->assertSame(2, (int) $solicitud->fresh()->estatus);
    }

    public function test_una_jefatura_no_puede_retirar_una_solicitud_ajena(): void
    {
        $jefe = $this->usuarioConRol(Role::JEFE_DEPARTAMENTO);
        $propietario = User::factory()->create();
        $solicitud = $this->crearSolicitud($propietario, 0);

        $this->actingAs($jefe)
            ->delete(route('solicitudes.destroy', $solicitud->id))
            ->assertRedirect(route('inicio'))
            ->assertSessionHas('error', 'No tienes acceso a esta solicitud.');

        $this->assertDatabaseHas('solicitudes_curso', [
            'id' => $solicitud->id,
            'deleted_at' => null,
        ]);
    }

    public function test_origen_otro_requiere_y_conserva_el_detalle_especifico(): void
    {
        $jefe = $this->usuarioConRol(Role::JEFE_DEPARTAMENTO);
        $departamento = Departamento::firstOrCreate(['nombre' => 'Ciencias Basicas']);
        $departamento->update(['user_id' => $jefe->id]);

        $datos = [
            'nombre' => 'Diseño de recursos digitales',
            'objetivo' => 'Fortalecer el diseño de materiales didácticos.',
            'instructor' => 'Especialista en tecnología educativa',
            'contacto_instructor' => 'instructor@example.test',
            'participantes' => 18,
            'prioridad' => 'Media',
            'origen' => 'Otro',
            'origen_otro' => 'Solicitud derivada de una reunión de academia.',
            'requerimientos' => 'Aula con equipo de cómputo.',
        ];

        $this->actingAs($jefe)
            ->post(route('solicitudes.store'), $datos)
            ->assertRedirect(route('solicitudes.propias.index'));

        $solicitud = SolicitudCurso::where('user_id', $jefe->id)->firstOrFail();
        $this->assertSame('Otro', $solicitud->origen);
        $this->assertSame('Solicitud derivada de una reunión de academia.', $solicitud->origen_otro);
    }

    public function test_origen_otro_sin_detalle_no_guarda_la_solicitud(): void
    {
        $jefe = $this->usuarioConRol(Role::JEFE_DEPARTAMENTO);
        $departamento = Departamento::firstOrCreate(['nombre' => 'Ciencias Basicas']);
        $departamento->update(['user_id' => $jefe->id]);

        $this->actingAs($jefe)
            ->from(route('solicitudes.create'))
            ->post(route('solicitudes.store'), [
                'nombre' => 'Diseño de recursos digitales',
                'objetivo' => 'Fortalecer el diseño de materiales didácticos.',
                'instructor' => 'Especialista en tecnología educativa',
                'contacto_instructor' => 'instructor@example.test',
                'participantes' => 18,
                'prioridad' => 'Media',
                'origen' => 'Otro',
                'origen_otro' => '   ',
                'requerimientos' => 'Aula con equipo de cómputo.',
            ])
            ->assertRedirect(route('solicitudes.create'))
            ->assertSessionHasErrors('origen_otro');

        $this->assertDatabaseMissing('solicitudes_curso', [
            'user_id' => $jefe->id,
            'nombre' => 'Diseño de recursos digitales',
        ]);
    }

    public function test_las_solicitudes_archivadas_no_aparecen_en_listados_activos(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN);
        $jefe = $this->usuarioConRol(Role::JEFE_DEPARTAMENTO);
        $archivada = $this->crearSolicitud($jefe, 1, 'Solicitud negada archivada');
        $activa = $this->crearSolicitud($jefe, 0, 'Solicitud activa');

        $this->actingAs($jefe)
            ->delete(route('solicitudes.destroy', $archivada->id))
            ->assertRedirect(route('solicitudes.propias.index'));

        $this->actingAs($jefe)
            ->get(route('solicitudes.propias.index'))
            ->assertOk()
            ->assertDontSee('Solicitud negada archivada')
            ->assertSee('Solicitud activa');

        $this->actingAs($admin)
            ->get(route('solicitudes.index'))
            ->assertOk()
            ->assertDontSee('Solicitud negada archivada')
            ->assertSee('Solicitud activa');
    }

    public function test_mis_solicitudes_muestra_acciones_segun_estatus(): void
    {
        $jefe = $this->usuarioConRol(Role::JEFE_DEPARTAMENTO);
        $pendiente = $this->crearSolicitud($jefe, 0, 'Pendiente propia');
        $negada = $this->crearSolicitud($jefe, 1, 'Negada propia');
        $aceptada = $this->crearSolicitud($jefe, 2, 'Aceptada propia');

        $response = $this->actingAs($jefe)->get(route('solicitudes.propias.index'));

        $response->assertOk()
            ->assertSee('title="Ver detalles"', false)
            ->assertSee('title="Eliminar"', false)
            ->assertSee('title="Archivar"', false)
            ->assertSee(route('solicitudes.destroy', $pendiente->id))
            ->assertSee(route('solicitudes.destroy', $negada->id))
            ->assertDontSee('action="'.route('solicitudes.destroy', $aceptada->id).'"', false)
            ->assertSee(route('solicitudes.show', $pendiente->id))
            ->assertSee(route('solicitudes.show', $negada->id))
            ->assertSee(route('solicitudes.show', $aceptada->id));
    }

    private function usuarioConRol(string $nombreRol): User
    {
        $usuario = User::factory()->create();
        $rol = Role::firstOrCreate(['nombre' => $nombreRol]);
        $usuario->roles()->attach($rol->id);

        return $usuario;
    }

    private function crearSolicitud(User $usuario, int $estatus, string $nombre = 'Solicitud de prueba'): SolicitudCurso
    {
        $departamento = Departamento::firstOrCreate(['nombre' => 'Ciencias Basicas']);

        $solicitud = SolicitudCurso::create([
            'user_id' => $usuario->id,
            'departamento_id' => $departamento->id,
            'nombre' => $nombre,
            'prioridad' => 'Alta',
            'objetivo' => 'Validar acciones de solicitudes',
            'instructor_propuesto' => 'Instructor de prueba',
            'contacto_propuesto' => 'prueba@example.test',
            'num_participantes' => 10,
            'origen' => 'Interno',
            'requerimientos' => 'Ninguno',
        ]);
        $solicitud->estatus = $estatus;
        $solicitud->save();

        return $solicitud;
    }
}
