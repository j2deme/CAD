<?php

namespace Tests\Feature\BaseDatos;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Curso;
use App\Models\CursoParticipante;
use App\Models\Departamento;
use App\Models\Participante;
use App\Models\Periodo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Comprueba por HTTP que una inscripción no se duplica.
 */
class InscripcionUnicaHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_la_segunda_inscripcion_al_mismo_curso_se_rechaza(): void
    {
        [$usuario, $participante] = $this->participanteConCuenta('inscripcion-unica@example.test');
        $curso = $this->curso('CUR-INS-01');

        $this->actingAs($usuario)
            ->post(route('inscripciones.store'), ['curso_id' => $curso->id])
            ->assertRedirect();

        $this->actingAs($usuario)
            ->post(route('inscripciones.store'), ['curso_id' => $curso->id])
            ->assertRedirect()
            ->assertSessionHas('error', 'Ya estás inscrito en este curso.');

        $this->assertSame(1, CursoParticipante::where([
            'curso_id' => $curso->id,
            'participante_id' => $participante->id,
        ])->count());
    }

    private function participanteConCuenta(string $email): array
    {
        $usuario = User::forceCreate([
            'email' => $email,
            'nombre' => 'Participante HTTP',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);

        $participante = Participante::create([
            'user_id' => $usuario->id,
            'plantel' => 'Central',
            'horas' => '10',
            'puesto' => 'Docente',
        ]);

        return [$usuario, $participante];
    }

    private function curso(string $numeroRegistro): Curso
    {
        $departamento = Departamento::create(['nombre' => 'Sistemas']);
        $periodo = Periodo::create(['periodo' => '2026-6', 'anio' => 2026, 'trimestre' => 6]);

        return Curso::create([
            'departamento_id' => $departamento->id,
            'nombre' => 'Curso de inscripción',
            'fecha_inicio' => '2026-12-01',
            'fecha_termino' => '2026-12-05',
            'objetivo' => 'Validar inscripción única',
            'modalidad' => 'Presencial',
            'lugar' => 'Aula 7',
            'horario' => '09:00-11:00',
            'duracion' => 10,
            'numero_registro' => $numeroRegistro,
            'periodo_id' => $periodo->id,
            'tipo' => 'Capacitación',
            'clase' => 'Docente',
            'limite_participantes' => 20,
        ]);
    }
}
