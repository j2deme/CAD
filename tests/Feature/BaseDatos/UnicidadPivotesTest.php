<?php

namespace Tests\Feature\BaseDatos;

use App\Models\Curso;
use App\Models\CursoInstructor;
use App\Models\CursoParticipante;
use App\Models\Departamento;
use App\Models\Instructor;
use App\Models\Participante;
use App\Models\Periodo;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Guardarraíl de unicidad de las tablas pivote.
 */
class UnicidadPivotesTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_indices_unicos_de_los_pivotes_existen(): void
    {
        $this->assertTrue(
            $this->indiceUnicoExiste('curso_participante', 'curso_participante_curso_id_participante_id_unique'),
            'Falta el índice único de inscripciones'
        );
        $this->assertTrue(
            $this->indiceUnicoExiste('curso_instructor', 'curso_instructor_curso_id_instructor_id_unique'),
            'Falta el índice único de asignaciones'
        );
    }

    public function test_no_se_puede_repetir_un_participante_en_el_mismo_curso(): void
    {
        $curso = $this->curso('CUR-UNI-01');
        $participante = $this->participante('unico@example.test');

        CursoParticipante::create([
            'curso_id' => $curso->id,
            'participante_id' => $participante->id,
        ]);

        $this->expectException(QueryException::class);

        CursoParticipante::create([
            'curso_id' => $curso->id,
            'participante_id' => $participante->id,
        ]);
    }

    public function test_no_se_puede_repetir_un_instructor_en_el_mismo_curso(): void
    {
        $curso = $this->curso('CUR-UNI-02');
        $instructor = $this->instructor('unico-instructor@example.test');

        CursoInstructor::create([
            'curso_id' => $curso->id,
            'instructor_id' => $instructor->id,
        ]);

        $this->expectException(QueryException::class);

        CursoInstructor::create([
            'curso_id' => $curso->id,
            'instructor_id' => $instructor->id,
        ]);
    }

    public function test_el_mismo_participante_puede_estar_en_cursos_distintos(): void
    {
        $cursoA = $this->curso('CUR-UNI-03');
        $cursoB = $this->curso('CUR-UNI-04');
        $participante = $this->participante('dos-cursos@example.test');

        CursoParticipante::create(['curso_id' => $cursoA->id, 'participante_id' => $participante->id]);
        CursoParticipante::create(['curso_id' => $cursoB->id, 'participante_id' => $participante->id]);

        $this->assertSame(2, CursoParticipante::where('participante_id', $participante->id)->count());
    }

    public function test_el_mismo_instructor_puede_estar_en_cursos_distintos(): void
    {
        $cursoA = $this->curso('CUR-UNI-05');
        $cursoB = $this->curso('CUR-UNI-06');
        $instructor = $this->instructor('dos-cursos-instructor@example.test');

        CursoInstructor::create(['curso_id' => $cursoA->id, 'instructor_id' => $instructor->id]);
        CursoInstructor::create(['curso_id' => $cursoB->id, 'instructor_id' => $instructor->id]);

        $this->assertSame(2, CursoInstructor::where('instructor_id', $instructor->id)->count());
    }

    private function indiceUnicoExiste(string $tabla, string $indice): bool
    {
        $conexion = DB::connection();

        if ($conexion->getDriverName() === 'sqlite') {
            $fila = $conexion->selectOne(
                "select name from sqlite_master where type = 'index' and tbl_name = ? and name = ? and sql like 'CREATE UNIQUE INDEX%'",
                [$tabla, $indice]
            );

            return $fila !== null;
        }

        $fila = $conexion->selectOne(
            'select index_name from information_schema.statistics where table_schema = database() and table_name = ? and index_name = ? and non_unique = 0 limit 1',
            [$tabla, $indice]
        );

        return $fila !== null;
    }

    private function curso(string $numeroRegistro): Curso
    {
        $departamento = Departamento::firstOrCreate(['nombre' => 'Sistemas']);
        $periodo = Periodo::firstOrCreate(['periodo' => '2026-5', 'anio' => 2026, 'trimestre' => 5]);

        return Curso::create([
            'departamento_id' => $departamento->id,
            'nombre' => 'Curso '.$numeroRegistro,
            'fecha_inicio' => '2026-11-02',
            'fecha_termino' => '2026-11-06',
            'objetivo' => 'Validar unicidad',
            'modalidad' => 'Presencial',
            'lugar' => 'Aula 6',
            'horario' => '09:00-11:00',
            'duracion' => 10,
            'numero_registro' => $numeroRegistro,
            'periodo_id' => $periodo->id,
            'tipo' => 'Capacitación',
            'clase' => 'Docente',
            'limite_participantes' => 20,
        ]);
    }

    private function participante(string $email): Participante
    {
        $usuario = User::forceCreate([
            'email' => $email,
            'nombre' => 'Participante único',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);

        return Participante::create([
            'user_id' => $usuario->id,
            'plantel' => 'Central',
            'horas' => '10',
            'puesto' => 'Docente',
        ]);
    }

    private function instructor(string $email): Instructor
    {
        $usuario = User::forceCreate([
            'email' => $email,
            'nombre' => 'Instructor único',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);

        return Instructor::create([
            'user_id' => $usuario->id,
            'cvu' => 'CVU-'.uniqid(),
        ]);
    }
}
