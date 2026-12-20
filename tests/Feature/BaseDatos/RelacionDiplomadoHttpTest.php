<?php

namespace Tests\Feature\BaseDatos;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Diplomado;
use App\Models\DiplomadoInstructor;
use App\Models\DiplomadoParticipante;
use App\Models\Instructor;
use App\Models\Participante;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Comprueba por HTTP que las solicitudes de diplomado no se duplican y que la
 * verificación pública sigue localizando los folios aprobados.
 */
class RelacionDiplomadoHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(VerifyCsrfToken::class);
        Storage::fake('custom_public');
    }

    public function test_una_segunda_solicitud_al_mismo_diplomado_se_rechaza(): void
    {
        [$usuario, $participante] = $this->participanteConCuenta('solicitud-diplomado@example.test');
        $diplomado = $this->diplomado('Diplomado de solicitud única');

        $datos = ['pdf' => UploadedFile::fake()->create('carta.pdf', 20, 'application/pdf')];

        $this->actingAs($usuario)
            ->post(route('diplomados.solicitudes.docente.store', $diplomado->id), $datos)
            ->assertRedirect();

        $this->actingAs($usuario)
            ->post(route('diplomados.solicitudes.docente.store', $diplomado->id), $datos)
            ->assertRedirect()
            ->assertSessionHas('info', 'Ya has solicitado este diplomado.');

        $this->assertSame(1, DiplomadoParticipante::where([
            'diplomado_id' => $diplomado->id,
            'participante_id' => $participante->id,
        ])->count());
    }

    public function test_la_misma_persona_puede_solicitar_diplomados_distintos(): void
    {
        [$usuario, $participante] = $this->participanteConCuenta('solicitud-dos-diplomados@example.test');
        $primero = $this->diplomado('Primer diplomado');
        $segundo = $this->diplomado('Segundo diplomado');

        $datos = ['pdf' => UploadedFile::fake()->create('carta.pdf', 20, 'application/pdf')];

        $this->actingAs($usuario)->post(route('diplomados.solicitudes.docente.store', $primero->id), $datos);
        $this->actingAs($usuario)->post(route('diplomados.solicitudes.docente.store', $segundo->id), $datos);

        $this->assertSame(2, DiplomadoParticipante::where('participante_id', $participante->id)->count());
    }

    public function test_la_verificacion_publica_encuentra_un_diploma_aprobado(): void
    {
        $usuario = $this->usuario('verificacion-diploma@example.test');
        $participante = Participante::create([
            'user_id' => $usuario->id,
            'plantel' => 'Central',
            'horas' => '10',
            'puesto' => 'Docente',
        ]);

        $diplomado = $this->diplomado('Diplomado verificable');

        DiplomadoParticipante::create([
            'diplomado_id' => $diplomado->id,
            'participante_id' => $participante->id,
            'estatus' => 2,
            'numero_registro' => 'TNM-169-01-2026/01',
        ]);

        $this->get(route('verificacion.diploma', 'TNM-169-01-2026/01'))
            ->assertOk()
            ->assertSee('VÁLIDO');
    }

    public function test_la_verificacion_publica_encuentra_un_instructor_aprobado(): void
    {
        $usuario = $this->usuario('verificacion-instructor@example.test');
        $instructor = Instructor::create([
            'user_id' => $usuario->id,
            'cvu' => 'CVU-VERIFICA',
        ]);

        $diplomado = $this->diplomado('Diplomado con instructor verificable');

        DiplomadoInstructor::create([
            'diplomado_id' => $diplomado->id,
            'instructor_id' => $instructor->id,
            'estatus' => 2,
            'numero_registro' => 'TNM-169-01-2026/I-01',
        ]);

        $this->get(route('verificacion.diploma', 'TNM-169-01-2026/I-01'))
            ->assertOk()
            ->assertSee('VÁLIDO');
    }

    public function test_borrar_un_diplomado_con_solicitudes_lo_archiva_y_conserva_la_verificacion(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN, 'admin-diplomado');
        [, $participante] = $this->participanteConCuenta('solicitud-archivo@example.test');
        $diplomado = $this->diplomado('Diplomado con solicitudes');

        DiplomadoParticipante::create([
            'diplomado_id' => $diplomado->id,
            'participante_id' => $participante->id,
            'estatus' => 2,
            'numero_registro' => 'TNM-169-01-2026/99',
        ]);

        $this->actingAs($admin)
            ->delete(route('diplomados.gestion.destroy', $diplomado->id))
            ->assertRedirect(route('diplomados.gestion.index'))
            ->assertSessionHas('success', 'Diplomado archivado. Su historial y sus folios se conservan.');

        $this->assertSoftDeleted('diplomados', ['id' => $diplomado->id]);
        $this->assertDatabaseHas('diplomado_participante', [
            'diplomado_id' => $diplomado->id,
            'participante_id' => $participante->id,
        ]);

        $this->get(route('verificacion.diploma', 'TNM-169-01-2026/99'))
            ->assertOk()
            ->assertSee('VÁLIDO');
    }

    public function test_un_diplomado_archivado_puede_restaurarse(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN, 'admin-restaurar');
        $diplomado = $this->diplomado('Diplomado por restaurar');
        $diplomado->delete();

        $this->assertSoftDeleted('diplomados', ['id' => $diplomado->id]);

        $this->actingAs($admin)
            ->put(route('diplomados.gestion.restaurar', $diplomado->id))
            ->assertRedirect(route('diplomados.gestion.archivados'))
            ->assertSessionHas('success', 'Diplomado restaurado correctamente.');

        $this->assertNotSoftDeleted('diplomados', ['id' => $diplomado->id]);
    }

    public function test_un_diplomado_archivado_sin_historial_se_puede_purgar(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN, 'admin-purgar');
        $diplomado = $this->diplomado('Diplomado sin historial');
        $diplomado->delete();

        $this->actingAs($admin)
            ->delete(route('diplomados.gestion.purgar', $diplomado->id))
            ->assertRedirect(route('diplomados.gestion.archivados'))
            ->assertSessionHas('success', 'Diplomado eliminado definitivamente.');

        $this->assertDatabaseMissing('diplomados', ['id' => $diplomado->id]);
    }

    public function test_un_diplomado_archivado_con_historial_no_se_puede_purgar(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN, 'admin-purgar-historial');
        [, $participante] = $this->participanteConCuenta('solicitud-purgar@example.test');
        $diplomado = $this->diplomado('Diplomado con historial');

        DiplomadoParticipante::create([
            'diplomado_id' => $diplomado->id,
            'participante_id' => $participante->id,
            'estatus' => 2,
        ]);

        $diplomado->delete();

        $this->actingAs($admin)
            ->delete(route('diplomados.gestion.purgar', $diplomado->id))
            ->assertRedirect(route('diplomados.gestion.archivados'))
            ->assertSessionHas('error', 'No se puede eliminar definitivamente un diplomado con historial. Restáuralo o conserva el archivo.');

        $this->assertSoftDeleted('diplomados', ['id' => $diplomado->id]);
        $this->assertDatabaseHas('diplomado_participante', ['diplomado_id' => $diplomado->id]);
    }

    public function test_borrar_un_diplomado_sin_dependencias_lo_elimina_fisicamente(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN, 'admin-sin-solicitudes');
        $diplomado = $this->diplomado('Diplomado sin solicitudes');

        $this->actingAs($admin)
            ->delete(route('diplomados.gestion.destroy', $diplomado->id))
            ->assertRedirect(route('diplomados.gestion.index'))
            ->assertSessionHas('success', 'Diplomado eliminado correctamente.');

        $this->assertDatabaseMissing('diplomados', ['id' => $diplomado->id]);
    }

    public function test_borrar_la_cuenta_elimina_sus_solicitudes(): void
    {
        [$usuario, $participante] = $this->participanteConCuenta('cuenta-cascada@example.test');
        $diplomado = $this->diplomado('Diplomado de cuenta eliminada');

        DiplomadoParticipante::create([
            'diplomado_id' => $diplomado->id,
            'participante_id' => $participante->id,
            'estatus' => 2,
        ]);

        $this->actingAs($usuario)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertRedirect(route('home'));

        $this->assertDatabaseMissing('users', ['id' => $usuario->id]);
        $this->assertDatabaseMissing('participantes', ['id' => $participante->id]);
        $this->assertDatabaseMissing('diplomado_participante', [
            'diplomado_id' => $diplomado->id,
            'participante_id' => $participante->id,
        ]);
    }

    public function test_la_vista_de_archivados_muestra_los_diplomados_archivados(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN, 'admin-vista-archivados');
        $diplomado = $this->diplomado('Diplomado visible en archivo');
        $diplomado->delete();

        $this->actingAs($admin)
            ->get(route('diplomados.gestion.archivados'))
            ->assertOk()
            ->assertSee('Diplomados Archivados')
            ->assertSee('Diplomado visible en archivo');
    }

    public function test_un_diplomado_archivado_conserva_la_generacion_de_constancias(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN, 'admin-constancia-archivada');
        $usuario = $this->usuario('constancia-archivada@example.test');

        \App\Models\DatoGeneral::create([
            'user_id' => $usuario->id,
            'nombre' => 'Ana',
            'apellido_paterno' => 'Pérez',
            'apellido_materno' => 'López',
        ]);

        $participante = Participante::create([
            'user_id' => $usuario->id,
            'plantel' => 'Central',
            'horas' => '10',
            'puesto' => 'Docente',
        ]);

        $diplomado = $this->diplomado('Diplomado archivado con constancia');

        $solicitud = DiplomadoParticipante::create([
            'diplomado_id' => $diplomado->id,
            'participante_id' => $participante->id,
            'estatus' => 2,
        ]);

        $diplomado->delete();

        $this->actingAs($admin)
            ->get(route('diplomados.constancias.show', [$diplomado->id, $solicitud->id, 'participante']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_una_solicitud_de_diplomado_resuelta_no_puede_negarse_de_nuevo(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN, 'admin-diplomado');
        [, $participante] = $this->participanteConCuenta('estado-diplomado@example.test');
        $diplomado = $this->diplomado('Diplomado con decisión final');
        $solicitud = DiplomadoParticipante::create([
            'diplomado_id' => $diplomado->id,
            'participante_id' => $participante->id,
            'estatus' => 2,
        ]);

        $this->actingAs($admin)
            ->put(route('diplomados.solicitudes.docente.negar', $solicitud->id))
            ->assertRedirect(route('diplomados.solicitudes.diplomado.index', $diplomado->id))
            ->assertSessionHas('error', 'Solo se pueden negar solicitudes de participante pendientes.');

        $this->assertSame(2, (int) $solicitud->fresh()->estatus);
    }

    public function test_administracion_registra_oferta_de_diplomado_externo(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN, 'admin-oferta-externa');
        $this->actingAs($admin)->post(route('diplomados.gestion.store'), [
            'nombre' => 'Diplomado de institución externa',
            'objetivo' => 'Seguimiento institucional de la oferta externa',
            'tipo' => 'Externo',
            'clase' => 'Docente',
            'sede' => 'Otra institución',
            'responsable' => 'Coordinación externa',
            'correo_contacto' => 'oferta@example.test',
            'inicio_oferta' => '2026-01-01',
            'termino_oferta' => '2026-01-31',
            'inicio_realizacion' => '2026-03-02',
            'termino_realizacion' => '2026-03-20',
        ])->assertRedirect(route('diplomados.gestion.index'));
        $this->assertDatabaseHas('diplomados', [
            'nombre' => 'Diplomado de institución externa', 'tipo' => 'Externo',
        ]);
    }

    public function test_alta_de_diplomado_rechaza_tipo_fuera_de_catalogo(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN, 'admin-tipo-diplomado');

        $this->actingAs($admin)
            ->from(route('diplomados.gestion.create'))
            ->post(route('diplomados.gestion.store'), [
                'nombre' => 'Diplomado de catálogo',
                'objetivo' => 'Validar el catálogo',
                'tipo' => 'Presencial',
                'clase' => 'Docente',
                'sede' => 'Central',
                'responsable' => 'Coordinación',
                'correo_contacto' => 'cad@example.test',
                'inicio_oferta' => '2026-01-01',
                'termino_oferta' => '2026-01-31',
                'inicio_realizacion' => '2026-03-02',
                'termino_realizacion' => '2026-03-20',
            ])
            ->assertRedirect(route('diplomados.gestion.create'))
            ->assertSessionHasErrors('tipo');

        $this->assertDatabaseMissing('diplomados', ['nombre' => 'Diplomado de catálogo']);
    }

    private function usuarioConRol(string $nombreRol, string $prefijo): User
    {
        $rol = Role::firstOrCreate(['nombre' => $nombreRol]);
        $usuario = $this->usuario($prefijo.'-'.uniqid().'@example.test');
        $usuario->roles()->attach($rol);

        return $usuario;
    }

    private function participanteConCuenta(string $email): array
    {
        $usuario = $this->usuario($email);

        $participante = Participante::create([
            'user_id' => $usuario->id,
            'plantel' => 'Central',
            'horas' => '10',
            'puesto' => 'Docente',
        ]);

        return [$usuario, $participante];
    }

    private function usuario(string $email): User
    {
        return User::forceCreate([
            'email' => $email,
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);
    }

    private function diplomado(string $nombre): Diplomado
    {
        return Diplomado::create([
            'nombre' => $nombre,
            'objetivo' => 'Validar la relación de diplomado',
            'tipo' => 'Interno',
            'clase' => 'Docente',
            'sede' => 'Central',
            'responsable' => 'Coordinación',
            'correo_contacto' => 'diplomado@example.test',
            'inicio_oferta' => '2026-01-01',
            'termino_oferta' => '2026-01-31',
            'inicio_realizacion' => '2026-03-02',
            'termino_realizacion' => '2026-03-20',
        ]);
    }
}
