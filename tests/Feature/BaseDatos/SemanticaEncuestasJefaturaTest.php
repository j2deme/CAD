<?php

namespace Tests\Feature\BaseDatos;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Curso;
use App\Models\CursoParticipante;
use App\Models\DatoGeneral;
use App\Models\Departamento;
use App\Models\Encuesta;
use App\Models\Participante;
use App\Models\Periodo;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Guardarraíles de las reglas semánticas de encuestas y jefaturas.
 *
 * La participación de una encuesta es una respuesta Sí/No y no una métrica de
 * asistencia. Cada departamento conserva una sola jefatura vigente.
 */
class SemanticaEncuestasJefaturaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(VerifyCsrfToken::class);
        $this->withoutVite();
    }

    public function test_la_participacion_de_encuesta_se_cuenta_como_si_y_no_sin_alterar_la_acreditacion(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN, 'admin-encuesta');
        $departamento = Departamento::create(['nombre' => 'Sistemas']);
        $periodo = Periodo::create(['periodo' => '2026-4', 'anio' => 2026, 'trimestre' => 4]);
        $curso = $this->curso($departamento, $periodo);

        $participanteUno = $this->participante('Participó');
        $participanteDos = $this->participante('No participó');
        $inscripcionUno = CursoParticipante::create([
            'curso_id' => $curso->id,
            'participante_id' => $participanteUno->id,
            'acreditado' => 2,
            'calificacion' => 90,
        ]);
        $inscripcionDos = CursoParticipante::create([
            'curso_id' => $curso->id,
            'participante_id' => $participanteDos->id,
            'acreditado' => 1,
            'calificacion' => 65,
        ]);

        $this->encuesta($curso, $participanteUno, 1);
        $this->encuesta($curso, $participanteDos, 0);

        $this->actingAs($admin)
            ->get(route('encuestas.resultados', $curso))
            ->assertOk()
            ->assertViewHas('resultados', fn (array $resultados) => $resultados['participacion'] === [1, 1]);

        $this->assertSame(2, (int) $inscripcionUno->fresh()->acreditado);
        $this->assertSame(1, (int) $inscripcionDos->fresh()->acreditado);
    }

    public function test_resultados_de_encuesta_respetan_la_jefatura_vigente_del_curso(): void
    {
        $departamento = Departamento::create(['nombre' => 'Sistemas']);
        $otroDepartamento = Departamento::create(['nombre' => 'Industrial']);
        $periodo = Periodo::create(['periodo' => '2026-4', 'anio' => 2026, 'trimestre' => 4]);
        $curso = $this->curso($departamento, $periodo);

        $jefe = $this->usuarioConRol(Role::JEFE_DEPARTAMENTO, 'jefe-resultados');
        $jefeAjeno = $this->usuarioConRol(Role::JEFE_DEPARTAMENTO, 'jefe-ajeno');
        $departamento->update(['user_id' => $jefe->id]);
        $otroDepartamento->update(['user_id' => $jefeAjeno->id]);

        $this->actingAs($jefe)
            ->get(route('encuestas.resultados', $curso))
            ->assertOk();

        $this->actingAs($jefeAjeno)
            ->get(route('encuestas.resultados', $curso))
            ->assertForbidden();
    }

    public function test_cada_departamento_tiene_una_sola_jefatura_vigente(): void
    {
        Role::firstOrCreate(['nombre' => Role::JEFE_DEPARTAMENTO]);
        $admin = $this->usuarioConRol(Role::ADMIN, 'admin-jefatura');
        $jefe = User::factory()->create();
        $otroJefe = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('departamentos.store'), [
                'nombre' => 'Sistemas',
                'jefe_departamento' => $jefe->id,
            ])
            ->assertRedirect(route('departamentos.index'));

        $departamento = Departamento::where('nombre', 'Sistemas')->firstOrFail();
        $this->assertSame($jefe->id, (int) $departamento->user_id);
        $this->assertSame($departamento->id, (int) $jefe->fresh()->datoGeneral->departamento_id);
        $this->assertTrue(
            $jefe->roles()->where('nombre', Role::JEFE_DEPARTAMENTO)->exists()
        );

        $this->actingAs($admin)
            ->from(route('departamentos.create'))
            ->post(route('departamentos.store'), [
                'nombre' => 'Sistemas Industrial',
                'jefe_departamento' => $jefe->id,
            ])
            ->assertRedirect(route('departamentos.create'))
            ->assertSessionHas('error', 'El usuario ya está asignado a otro departamento.');
        $this->assertDatabaseCount('departamentos', 1);

        $this->actingAs($admin)
            ->put(route('departamentos.update', $departamento), [
                'nombre' => 'Sistemas',
                'jefe_departamento' => $otroJefe->id,
            ])
            ->assertRedirect(route('departamentos.index'));

        $this->assertSame($otroJefe->id, (int) $departamento->fresh()->user_id);
        $this->assertSame($departamento->id, (int) $otroJefe->fresh()->datoGeneral->departamento_id);
        $this->assertTrue(
            $otroJefe->roles()->where('nombre', Role::JEFE_DEPARTAMENTO)->exists()
        );

        $this->actingAs($admin)
            ->delete(route('departamentos.destroy', $departamento))
            ->assertRedirect(route('departamentos.index'))
            ->assertSessionHas('error', 'No se puede eliminar este departamento porque tiene un jefe asignado.');
        $this->assertDatabaseHas('departamentos', ['id' => $departamento->id]);
    }

    private function usuarioConRol(string $nombreRol, string $prefijo): User
    {
        $rol = Role::firstOrCreate(['nombre' => $nombreRol]);
        $usuario = User::forceCreate([
            'email' => $prefijo.'-'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);
        $usuario->roles()->attach($rol);

        return $usuario;
    }

    private function participante(string $nombre): Participante
    {
        $usuario = User::forceCreate([
            'email' => 'participante-'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);

        DatoGeneral::create([
            'user_id' => $usuario->id,
            'nombre' => $nombre,
            'apellido_paterno' => 'Prueba',
            'apellido_materno' => 'Encuesta',
        ]);

        return Participante::create([
            'user_id' => $usuario->id,
            'plantel' => 'Central',
            'horas' => '10',
            'puesto' => 'Docente',
        ]);
    }

    private function curso(Departamento $departamento, Periodo $periodo): Curso
    {
        return Curso::create([
            'departamento_id' => $departamento->id,
            'nombre' => 'Curso con encuestas',
            'fecha_inicio' => '2026-10-05',
            'fecha_termino' => '2026-10-09',
            'objetivo' => 'Evaluar la satisfacción del curso',
            'modalidad' => 'Presencial',
            'lugar' => 'Aula 5',
            'horario' => '09:00-11:00',
            'duracion' => 40,
            'numero_registro' => 'CUR-ENC-001',
            'periodo_id' => $periodo->id,
            'tipo' => 'Curso',
            'clase' => 'Docente',
            'limite_participantes' => 20,
            'estatus' => 0,
            'estado_calificacion' => 2,
        ]);
    }

    private function encuesta(Curso $curso, Participante $participante, int $participacion): Encuesta
    {
        return Encuesta::create([
            'curso_id' => $curso->id,
            'participante_id' => $participante->id,
            'evento_expectativas' => 4,
            'evento_objetivo' => 4,
            'instructor_dudas' => 4,
            'contenidos_material' => 4,
            'contenidos_curso' => 4,
            'condiciones_adecuadas' => 4,
            'personal_organizador' => 4,
            'instructor_habilidad' => 4,
            'instructor_exposicion' => 4,
            'instructor_aclara' => 4,
            'competencias_desarrolladas' => 4,
            'competencias_adquiridas' => 4,
            'competencias_comprension' => 4,
            'participacion' => $participacion,
        ]);
    }
}
