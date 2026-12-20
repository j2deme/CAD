<?php

namespace Tests\Feature\BaseDatos;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Curso;
use App\Models\CursoInstructor;
use App\Models\CursoParticipante;
use App\Models\DatoGeneral;
use App\Models\Departamento;
use App\Models\Instructor;
use App\Models\Participante;
use App\Models\Periodo;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Guardarraíl del renombre de los modelos de relación.
 *
 * Las clases adoptan la convención PascalCase, pero siguen apuntando a las
 * tablas físicas existentes y a los contratos de URL ya distribuidos.
 */
class ModelosRelacionHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_los_modelos_apuntan_a_las_tablas_convencionales(): void
    {
        $this->assertSame('curso_participante', (new CursoParticipante())->getTable());
        $this->assertSame('curso_instructor', (new CursoInstructor())->getTable());
    }

    public function test_el_esquema_final_no_conserva_las_tablas_historicas(): void
    {
        $this->assertTrue(Schema::hasTable('curso_participante'));
        $this->assertTrue(Schema::hasTable('curso_instructor'));
        $this->assertFalse(Schema::hasTable('cursos_participantes'));
        $this->assertFalse(Schema::hasTable('cursos_instructores'));
    }

    public function test_las_relaciones_del_curso_resuelven_los_modelos_renombrados(): void
    {
        $curso = new Curso();

        $this->assertInstanceOf(CursoParticipante::class, $curso->cursoParticipantes()->getRelated());
        $this->assertInstanceOf(CursoInstructor::class, $curso->cursoInstructores()->getRelated());

        $this->assertSame('curso_participante', $curso->cursoParticipantes()->getRelated()->getTable());
        $this->assertSame('curso_instructor', $curso->cursoInstructores()->getRelated()->getTable());
    }

    public function test_un_instructor_guarda_la_calificacion_en_el_registro_correcto(): void
    {
        $usuarioInstructor = $this->usuarioConRol(Role::INSTRUCTOR, 'instructor-califica');
        $instructor = Instructor::create(['user_id' => $usuarioInstructor->id, 'cvu' => 'CVU-CALIFICA']);

        $curso = $this->cursoConDatos('Curso para calificar');
        $curso->instructores()->attach($instructor->id);

        $participante = $this->participante('Participante Calificado');
        $inscripcion = CursoParticipante::create([
            'participante_id' => $participante->id,
            'curso_id' => $curso->id,
            'acreditado' => 1,
            'numero_registro' => 'TNM-169-01-2026/01',
        ]);

        $this->actingAs($usuarioInstructor)
            ->put(route('instructor.calificaciones.update', $inscripcion), [
                'calificacion' => 85,
                'comentarios' => 'Cumplió con los criterios',
            ])
            ->assertRedirect(route('instructor.cursos.show', $curso->id));

        $this->assertDatabaseHas('curso_participante', [
            'id' => $inscripcion->id,
            'calificacion' => 85,
            'acreditado' => 2,
        ]);
    }

    public function test_la_acreditacion_exige_calificacion_minima_de_70(): void
    {
        $usuario = $this->usuarioConRol(Role::INSTRUCTOR, 'instructor-umbral');
        $instructor = Instructor::create(['user_id' => $usuario->id]);
        $curso = $this->cursoConDatos('Curso con umbral institucional');
        $curso->instructores()->attach($instructor->id);
        $inscripcion = CursoParticipante::create([
            'participante_id' => $this->participante('Docente de prueba')->id,
            'curso_id' => $curso->id,
        ]);

        $this->actingAs($usuario)->put(route('instructor.calificaciones.update', $inscripcion), [
            'calificacion' => 69,
        ])->assertRedirect();
        $this->assertSame(1, (int) $inscripcion->fresh()->acreditado);

        $this->actingAs($usuario)->put(route('instructor.calificaciones.update', $inscripcion), [
            'calificacion' => 70,
        ])->assertRedirect();
        $this->assertSame(2, (int) $inscripcion->fresh()->acreditado);
    }

    public function test_la_verificacion_publica_encuentra_la_inscripcion_renombrada(): void
    {
        $curso = $this->cursoConDatos('Curso verificable');
        $participante = $this->participante('Ana Verificable');

        CursoParticipante::create([
            'participante_id' => $participante->id,
            'curso_id' => $curso->id,
            'acreditado' => 2,
            'numero_registro' => 'TNM-169-02-2026/07',
        ]);

        $this->get(route('verificacion.general', 'TNM-169-02-2026/07'))
            ->assertOk()
            ->assertSee('VÁLIDO')
            ->assertSee('Curso verificable');
    }

    private function cursoConDatos(string $nombre): Curso
    {
        $departamento = Departamento::create(['nombre' => 'Sistemas']);
        $periodo = Periodo::create(['periodo' => '2026-3', 'anio' => 2026, 'trimestre' => 3]);

        return Curso::create([
            'departamento_id' => $departamento->id,
            'nombre' => $nombre,
            'fecha_inicio' => '2026-06-01',
            'fecha_termino' => '2026-06-05',
            'objetivo' => 'Verificar el renombre de modelos',
            'modalidad' => 'Presencial',
            'lugar' => 'Aula 4',
            'horario' => '09:00-11:00',
            'duracion' => 10,
            'numero_registro' => 'CUR-2026-900',
            'periodo_id' => $periodo->id,
            'tipo' => 'Curso',
            'clase' => 'Docente',
            'limite_participantes' => 20,
        ]);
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
            'apellido_materno' => 'Renombre',
        ]);

        return Participante::create([
            'user_id' => $usuario->id,
            'plantel' => 'Central',
            'horas' => '10',
            'puesto' => 'Docente',
        ]);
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
}
