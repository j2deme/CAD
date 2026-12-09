<?php

namespace Tests\Feature\BaseDatos;

use App\Models\Curso;
use App\Models\CursoInstructor;
use App\Models\CursoParticipante;
use App\Models\DatoGeneral;
use App\Models\Departamento;
use App\Models\Diplomado;
use App\Models\DiplomadoInstructor;
use App\Models\DiplomadoParticipante;
use App\Models\Instructor;
use App\Models\Participante;
use App\Models\User;
use Tests\TestCase;

/**
 * Guardarraíl de nombres de relación.
 *
 * Comprueba que las relaciones usan la convención y que los nombres
 * heredados ya no existen. No toca la base: solo inspecciona los modelos.
 */
class RelacionesConvencionTest extends TestCase
{
    public function test_las_relaciones_de_curso_usan_la_convencion(): void
    {
        $curso = new Curso();

        $this->assertInstanceOf(CursoParticipante::class, $curso->cursoParticipantes()->getRelated());
        $this->assertSame('curso_participante', $curso->cursoParticipantes()->getRelated()->getTable());

        $this->assertInstanceOf(CursoInstructor::class, $curso->cursoInstructores()->getRelated());
        $this->assertSame('curso_instructor', $curso->cursoInstructores()->getRelated()->getTable());
    }

    public function test_los_datos_generales_de_la_cuenta_usan_la_convencion(): void
    {
        $user = new User();

        $this->assertInstanceOf(DatoGeneral::class, $user->datoGeneral()->getRelated());
        $this->assertSame('datos_generales', $user->datoGeneral()->getRelated()->getTable());
    }

    public function test_la_cuenta_resuelve_su_departamento(): void
    {
        $this->assertInstanceOf(Departamento::class, (new User())->departamento()->getRelated());
    }

    public function test_las_solicitudes_de_instructor_del_diplomado_usan_la_convencion(): void
    {
        $diplomado = new Diplomado();

        $this->assertInstanceOf(DiplomadoInstructor::class, $diplomado->solicitudesInstructores()->getRelated());
        $this->assertSame('diplomado_instructor', $diplomado->solicitudesInstructores()->getRelated()->getTable());
        $this->assertInstanceOf(DiplomadoParticipante::class, $diplomado->solicitudesParticipantes()->getRelated());
        $this->assertSame('diplomado_participante', $diplomado->solicitudesParticipantes()->getRelated()->getTable());
    }

    public function test_las_solicitudes_desde_la_persona_usan_la_convencion(): void
    {
        $this->assertInstanceOf(DiplomadoParticipante::class, (new Participante())->solicitudesDiplomado()->getRelated());
        $this->assertSame('diplomado_participante', (new Participante())->solicitudesDiplomado()->getRelated()->getTable());

        $this->assertInstanceOf(DiplomadoInstructor::class, (new Instructor())->solicitudesDiplomado()->getRelated());
        $this->assertSame('diplomado_instructor', (new Instructor())->solicitudesDiplomado()->getRelated()->getTable());
    }

    public function test_las_inscripciones_de_la_cuenta_usan_la_convencion(): void
    {
        $user = new User();

        $this->assertInstanceOf(CursoParticipante::class, $user->inscripciones()->getRelated());
        $this->assertSame('curso_participante', $user->inscripciones()->getRelated()->getTable());
    }

    public function test_los_nombres_de_relacion_heredados_ya_no_existen(): void
    {
        $this->assertFalse(method_exists(Curso::class, 'cursos_participantes'));
        $this->assertFalse(method_exists(Curso::class, 'cursos_instructores'));
        $this->assertFalse(method_exists(User::class, 'datos_generales'));
        $this->assertFalse(method_exists(User::class, 'cursosinscritos'));
        $this->assertFalse(method_exists(Diplomado::class, 'solicitud_instructor'));
        $this->assertFalse(method_exists(Diplomado::class, 'solicitudDocentes'));
        $this->assertFalse(method_exists(Participante::class, 'solicitudDocentes'));
        $this->assertFalse(method_exists(Instructor::class, 'solicitudInstructores'));
    }
}
