<?php

namespace Tests\Feature\Rutas;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Lote 1 de la fase 1: nombres canónicos de usuarios.
 *
 * El renombre no cambia URIs ni métodos. Estas pruebas fijan el contrato para
 * que una futura limpieza no reintroduzca los nombres anteriores sin querer.
 */
class RenombresRutasTest extends TestCase
{
    public function test_los_nombres_canonicos_de_usuarios_conservan_su_uri_y_metodo(): void
    {
        $esperadas = [
            'usuarios.create' => ['GET', 'register'],
            'usuarios.store' => ['POST', 'register'],
            'usuarios.edit' => ['GET', 'usuarios/{usuario}/edit'],
            'usuarios.update' => ['PUT', 'usuarios/{usuario}'],
            'usuarios.activar' => ['PUT', 'usuarios/{usuario}/activar'],
            'usuarios.desactivar' => ['PUT', 'usuarios/{usuario}/desactivar'],
            'usuarios.show' => ['GET', 'usuarios/{usuario}'],
        ];

        foreach ($esperadas as $nombre => [$metodo, $uri]) {
            $this->assertTrue(Route::has($nombre), "Falta la ruta '{$nombre}'.");

            $ruta = Route::getRoutes()->getByName($nombre);

            $this->assertContains(
                $metodo,
                $ruta->methods(),
                "La ruta '{$nombre}' no responde al método {$metodo}."
            );

            $this->assertSame(
                $uri,
                $ruta->uri(),
                "La ruta '{$nombre}' cambió de URI; la fase 1 no debe tocar URLs."
            );
        }
    }

    public function test_los_nombres_canonicos_de_cursos_conservan_su_uri_y_metodo(): void
    {
        $esperadas = [
            'cursos.iniciar' => ['PUT', 'cursos/{curso}/iniciar'],
            'cursos.terminar' => ['PUT', 'cursos/{curso}/terminar'],
            'inscripciones.store' => ['POST', 'inscripciones'],
            'inscripciones.destroy' => ['DELETE', 'inscripciones/{participante}'],
            'cursos.cursando.index' => ['GET', 'cursos/cursando'],
            'cursos.terminados.index' => ['GET', 'cursos/terminados'],
            'cursos.terminados.show' => ['GET', 'cursos/terminados/{curso}'],
            'cursos.disponibles.index' => ['GET', 'cursos/disponibles'],
            'cursos.estadisticas.index' => ['GET', 'cursos/estadisticas'],
            'cursos.estadisticas.show' => ['GET', 'cursos/estadisticas/{anio}'],
            'cursos.calificaciones.entregar' => ['GET', 'admin/entregar-calificacion/{id}'],
            'cursos.calificaciones.devolver' => ['GET', 'admin/devolver-calificacion/{id}'],
            'cursos.pdf' => ['GET', 'curso/{curso_id}/pdf'],
            'cursos.constancias.show' => ['GET', 'curso/{curso_id}/constancia/{participante_id}'],
            'cursos.reconocimientos.instructor' => ['GET', 'curso/{curso_id}/reconocimiento-instructor/{instructor_id}'],
            'cursos.ficha_tecnica.store' => ['POST', 'curso/{curso_id}/subir-ficha-tecnica'],
            'cursos.index' => ['GET', 'cursos'],
            'cursos.store' => ['POST', 'cursos'],
            'cursos.show' => ['GET', 'cursos/{curso}'],
            'cursos.create' => ['GET', 'cursos/registrar/{solicitud}'],
            'cursos.edit' => ['GET', 'cursos/{curso}/edit'],
            'cursos.update' => ['PUT', 'cursos/{curso}'],
            'cursos.destroy' => ['DELETE', 'cursos/{curso}'],
        ];

        foreach ($esperadas as $nombre => [$metodo, $uri]) {
            $this->assertTrue(Route::has($nombre), "Falta la ruta '{$nombre}'.");

            $ruta = Route::getRoutes()->getByName($nombre);

            $this->assertContains(
                $metodo,
                $ruta->methods(),
                "La ruta '{$nombre}' no responde al método {$metodo}."
            );

            $this->assertSame(
                $uri,
                $ruta->uri(),
                "La ruta '{$nombre}' cambió de URI; la fase 1 no debe tocar URLs."
            );
        }
    }

    public function test_los_nombres_canonicos_de_instructor_y_encuestas_conservan_su_uri_y_metodo(): void
    {
        $esperadas = [
            'encuestas.formulario' => ['GET', 'encuesta/{curso_id}'],
            'encuestas.store' => ['POST', 'encuesta'],
            'encuestas.resultados' => ['GET', 'encuestas/resultados/{curso_id}'],
            'instructor.cursos.index' => ['GET', 'instructor/cursos'],
            'instructor.cursos.show' => ['GET', 'instructor/curso/{id}'],
            'instructor.calificaciones.edit' => ['GET', 'instructor/calificar/{id}'],
            'instructor.calificaciones.update' => ['PUT', 'instructor/calificar/{cursos_participante}'],
            'instructor.calificaciones.subir' => ['GET', 'instructor/subir-calificacion/{id}'],
        ];

        foreach ($esperadas as $nombre => [$metodo, $uri]) {
            $this->assertTrue(Route::has($nombre), "Falta la ruta '{$nombre}'.");

            $ruta = Route::getRoutes()->getByName($nombre);

            $this->assertContains(
                $metodo,
                $ruta->methods(),
                "La ruta '{$nombre}' no responde al método {$metodo}."
            );

            $this->assertSame(
                $uri,
                $ruta->uri(),
                "La ruta '{$nombre}' cambió de URI; la fase 1 no debe tocar URLs."
            );
        }
    }

    public function test_los_nombres_canonicos_de_solicitudes_conservan_su_uri_y_metodo(): void
    {
        $esperadas = [
            'solicitudes.index' => ['GET', 'solicitudes'],
            'solicitudes.negar' => ['PUT', 'solicitudes/{solicitud}/negar'],
            'solicitudes.show' => ['GET', 'solicitudes/{solicitud}'],
            'solicitudes.create' => ['GET', 'solicitudes/create'],
            'solicitudes.store' => ['POST', 'solicitudes'],
            'solicitudes.propias.index' => ['GET', 'solicitudes/propias'],
            'solicitudes.destroy' => ['DELETE', 'solicitudes/{solicitud}'],
        ];

        foreach ($esperadas as $nombre => [$metodo, $uri]) {
            $this->assertTrue(Route::has($nombre), "Falta la ruta '{$nombre}'.");

            $ruta = Route::getRoutes()->getByName($nombre);

            $this->assertContains(
                $metodo,
                $ruta->methods(),
                "La ruta '{$nombre}' no responde al método {$metodo}."
            );

            $this->assertSame(
                $uri,
                $ruta->uri(),
                "La ruta '{$nombre}' cambió de URI; la fase 1 no debe tocar URLs."
            );
        }
    }

    public function test_los_nombres_canonicos_de_diplomados_navegacion_conservan_su_uri_y_metodo(): void
    {
        $esperadas = [
            'diplomados.ofertas.index' => ['GET', 'diplomados/oferta'],
            'diplomados.docente.cursos.index' => ['GET', 'diplomados/en-curso/docente'],
            'diplomados.docente.cursos.terminados' => ['GET', 'diplomados/terminados/docente'],
            'diplomados.docente.cursos.show' => ['GET', 'diplomados/detalle/participante/{id}'],
            'diplomados.cursos.show' => ['GET', 'diplomados/detalle/{id}'],
            'diplomados.instructor.cursos.index' => ['GET', 'diplomados/en-curso/instructor'],
            'diplomados.instructor.cursos.terminados' => ['GET', 'diplomados/terminados/instructor'],
            'diplomados.instructor.cursos.show' => ['GET', 'diplomados/detalle/instructor/{id}'],
            'diplomados.modulos.show' => ['GET', 'diplomados/modulo/detalle/{modulo}'],
            'diplomados.calificaciones.update' => ['POST', 'diplomados/calificar/participante'],
            'diplomados.cursos.docentes.index' => ['GET', 'diplomados/docentes-inscritos/{id}'],
            'diplomados.constancias.show' => ['GET', 'diplomados/constancia/{diplomado_id}/{participante_id}/{tipo}'],
        ];

        foreach ($esperadas as $nombre => [$metodo, $uri]) {
            $this->assertTrue(Route::has($nombre), "Falta la ruta '{$nombre}'.");

            $ruta = Route::getRoutes()->getByName($nombre);

            $this->assertContains(
                $metodo,
                $ruta->methods(),
                "La ruta '{$nombre}' no responde al método {$metodo}."
            );

            $this->assertSame(
                $uri,
                $ruta->uri(),
                "La ruta '{$nombre}' cambió de URI; la fase 1 no debe tocar URLs."
            );
        }
    }

    public function test_los_nombres_canonicos_de_diplomados_gestion_conservan_su_uri_y_metodo(): void
    {
        $esperadas = [
            'diplomados.gestion.index' => ['GET', 'diplomados/diplomados'],
            'diplomados.gestion.create' => ['GET', 'diplomados/diplomados/crear'],
            'diplomados.gestion.store' => ['POST', 'diplomados/diplomados'],
            'diplomados.gestion.edit' => ['GET', 'diplomados/diplomados/{id}/editar'],
            'diplomados.gestion.update' => ['PUT', 'diplomados/diplomados/{id}'],
            'diplomados.gestion.destroy' => ['DELETE', 'diplomados/diplomados/{id}'],
            'diplomados.solicitudes.diplomado.index' => ['GET', 'diplomados/solicitudes/{id}'],
            'diplomados.solicitudes.docente.aceptar' => ['PUT', 'diplomados/solicitud-docente/aceptar/{id}'],
            'diplomados.solicitudes.docente.negar' => ['PUT', 'diplomados/solicitud-docente/negar/{id}'],
            'diplomados.solicitudes.instructor.aceptar' => ['PUT', 'diplomados/solicitud-instructor/aceptar/{id}'],
            'diplomados.solicitudes.instructor.negar' => ['PUT', 'diplomados/solicitud-instructor/negar/{id}'],
            'diplomados.registros.store' => ['POST', 'diplomados/guardar-registro'],
        ];

        foreach ($esperadas as $nombre => [$metodo, $uri]) {
            $this->assertTrue(Route::has($nombre), "Falta la ruta '{$nombre}'.");

            $ruta = Route::getRoutes()->getByName($nombre);

            $this->assertContains(
                $metodo,
                $ruta->methods(),
                "La ruta '{$nombre}' no responde al método {$metodo}."
            );

            $this->assertSame(
                $uri,
                $ruta->uri(),
                "La ruta '{$nombre}' cambió de URI; la fase 1 no debe tocar URLs."
            );
        }
    }

    public function test_los_nombres_canonicos_de_capacitacion_externa_conservan_su_uri_y_metodo(): void
    {
        $esperadas = [
            'externa.registros.create' => ['GET', 'externa/formulario'],
            'externa.registros.store' => ['POST', 'externa/store'],
            'externa.registros.propios.index' => ['GET', 'externa/mis-capacitaciones'],
            'externa.registros.destroy' => ['DELETE', 'externa/eliminar/{id}'],
            'externa.registros.index' => ['GET', 'externa/datos'],
            'externa.registros.filtrar' => ['GET', 'externa/filtrar'],
            'externa.registros.actualizar_status' => ['PUT', 'externa/actualizar-status/{id}'],
            'externa.registros.actualizar_folio' => ['PUT', 'externa/actualizar-folio/{id}'],
            'externa.registros.actualizar_datos' => ['POST', 'externa/actualizar-datos/{id}'],
            'externa.constancias.show' => ['GET', 'externa/constancia/{id}'],
        ];

        foreach ($esperadas as $nombre => [$metodo, $uri]) {
            $this->assertTrue(Route::has($nombre), "Falta la ruta '{$nombre}'.");

            $ruta = Route::getRoutes()->getByName($nombre);

            $this->assertContains(
                $metodo,
                $ruta->methods(),
                "La ruta '{$nombre}' no responde al método {$metodo}."
            );

            $this->assertSame(
                $uri,
                $ruta->uri(),
                "La ruta '{$nombre}' cambió de URI; la fase 1 no debe tocar URLs."
            );
        }
    }

    public function test_los_aliases_uri_de_usuarios_y_solicitudes_siguen_resolviendo(): void
    {
        $expectativas = [
            'legacy.usuarios.activar' => ['PUT', 'usuario/{id}/Activar'],
            'legacy.usuarios.desactivar' => ['PUT', 'usuario/{id}/desactivar'],
            'legacy.solicitudes.negar' => ['PUT', 'solicitud/negar/{id}'],
            'legacy.solicitudes.destroy' => ['DELETE', 'SolicitarCursos/{id}'],
        ];

        foreach ($expectativas as $nombre => [$metodo, $uri]) {
            $this->assertTrue(Route::has($nombre), "Falta el alias URI '{$nombre}'.");

            $ruta = Route::getRoutes()->getByName($nombre);

            $this->assertContains($metodo, $ruta->methods());
            $this->assertSame($uri, $ruta->uri());
        }

        foreach ([
            'legacy.usuarios.edit',
            'legacy.usuarios.show',
            'legacy.solicitudes.index',
            'legacy.solicitudes.show',
            'legacy.solicitudes.create',
            'legacy.solicitudes.propias',
        ] as $nombre) {
            $this->assertTrue(Route::has($nombre), "Falta la redirección legacy '{$nombre}'.");
        }
    }

    public function test_los_aliases_uri_de_cursos_siguen_resolviendo(): void
    {
        $esperadas = [
            'legacy.cursos.index' => ['GET', 'Cursos'],
            'legacy.cursos.show' => ['GET', 'Curso/{id}'],
            'legacy.cursos.cursando' => ['GET', 'CursosCursando'],
            'legacy.cursos.disponibles' => ['GET', 'CursosDisponibles'],
            'legacy.cursos.docente' => ['GET', 'CursosDocente'],
            'legacy.cursos.terminados' => ['GET', 'CursosTerminados'],
            'legacy.cursos.terminados.show' => ['GET', 'CursoTerminado/{id}'],
            'legacy.cursos.edit' => ['GET', 'EditarCurso/{id}'],
            'legacy.cursos.create' => ['GET', 'RegistrarCurso/{id}'],
            'legacy.cursos.store' => ['POST', 'Cursos'],
            'legacy.cursos.update' => ['PUT', 'Curso/{id}'],
            'legacy.cursos.terminar' => ['PUT', 'CursoTerminar/{id}'],
            'legacy.cursos.iniciar' => ['PUT', 'CursoIniciar/{id}'],
            'legacy.cursos.destroy' => ['DELETE', 'Curso/{id}'],
            'legacy.inscripciones.store' => ['POST', 'CursoParticipante'],
            'legacy.inscripciones.destroy' => ['DELETE', 'CursoParticipante/{id}'],
        ];

        foreach ($esperadas as $nombre => [$metodo, $uri]) {
            $this->assertTrue(Route::has($nombre), "Falta el alias URI '{$nombre}'.");

            $ruta = Route::getRoutes()->getByName($nombre);

            $this->assertContains($metodo, $ruta->methods());
            $this->assertSame($uri, $ruta->uri());
        }
    }

    public function test_los_nombres_anteriores_ya_no_estan_registrados(): void
    {
        foreach (array_keys(config('rutas-compatibilidad.renamed', [])) as $nombre) {
            $this->assertFalse(
                Route::has($nombre),
                "El nombre anterior '{$nombre}' sigue registrado."
            );
        }
    }

    public function test_el_mapa_de_renombres_apunta_a_rutas_existentes(): void
    {
        foreach (config('rutas-compatibilidad.renamed', []) as $anterior => $canonico) {
            $this->assertTrue(
                Route::has($canonico),
                "El renombre '{$anterior}' apunta a '{$canonico}', que no existe."
            );
        }
    }
}
