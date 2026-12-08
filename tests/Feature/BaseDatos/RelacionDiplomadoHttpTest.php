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
            ->post(route('diplomados.solicitar_docente_oferta.store', $diplomado->id), $datos)
            ->assertRedirect();

        $this->actingAs($usuario)
            ->post(route('diplomados.solicitar_docente_oferta.store', $diplomado->id), $datos)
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

        $this->actingAs($usuario)->post(route('diplomados.solicitar_docente_oferta.store', $primero->id), $datos);
        $this->actingAs($usuario)->post(route('diplomados.solicitar_docente_oferta.store', $segundo->id), $datos);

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

    public function test_borrar_un_diplomado_con_solicitudes_se_bloquea_por_http(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN, 'admin-diplomado');
        [, $participante] = $this->participanteConCuenta('solicitud-bloqueo@example.test');
        $diplomado = $this->diplomado('Diplomado con solicitudes');

        DiplomadoParticipante::create([
            'diplomado_id' => $diplomado->id,
            'participante_id' => $participante->id,
            'estatus' => 2,
        ]);

        $this->actingAs($admin)
            ->delete(route('diplomados.gestion.destroy', $diplomado->id))
            ->assertRedirect(route('diplomados.gestion.index'))
            ->assertSessionHas('error', 'No se puede eliminar un diplomado con solicitudes registradas.');

        $this->assertDatabaseHas('diplomados', ['id' => $diplomado->id]);
        $this->assertDatabaseHas('diplomado_participante', ['diplomado_id' => $diplomado->id]);
    }

    public function test_borrar_un_diplomado_sin_solicitudes_funciona(): void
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
            'nombre' => 'Usuario de diplomado',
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
            'tipo' => 'Presencial',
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
