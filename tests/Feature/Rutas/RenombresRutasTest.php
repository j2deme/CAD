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
                "La ruta '{$nombre}' no usa la URI canónica esperada."
            );
        }
    }

    public function test_los_nombres_canonicos_de_cursos_usan_su_uri_canonica(): void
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
            'cursos.calificaciones.entregar' => ['GET', 'cursos/{curso}/calificaciones/entregar'],
            'cursos.calificaciones.devolver' => ['GET', 'cursos/{curso}/calificaciones/devolver'],
            'cursos.pdf' => ['GET', 'cursos/{curso}/pdf'],
            'cursos.constancias.show' => ['GET', 'cursos/{curso}/constancias/{participante}'],
            'cursos.reconocimientos.instructor' => ['GET', 'cursos/{curso}/reconocimientos/instructor/{instructor}'],
            'cursos.ficha_tecnica.store' => ['POST', 'cursos/{curso}/ficha-tecnica'],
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
                "La ruta '{$nombre}' no usa la URI canónica esperada."
            );
        }
    }

    public function test_los_nombres_canonicos_de_instructor_y_encuestas_usan_su_uri_canonica(): void
    {
        $esperadas = [
            'encuestas.formulario' => ['GET', 'encuestas/{curso}'],
            'encuestas.store' => ['POST', 'encuestas'],
            'encuestas.resultados' => ['GET', 'encuestas/{curso}/resultados'],
            'instructor.cursos.index' => ['GET', 'instructor/cursos'],
            'instructor.cursos.show' => ['GET', 'instructor/cursos/{curso}'],
            'instructor.calificaciones.edit' => ['GET', 'instructor/calificaciones/{inscripcion}/edit'],
            'instructor.calificaciones.update' => ['PUT', 'instructor/calificaciones/{inscripcion}'],
            'instructor.calificaciones.subir' => ['GET', 'instructor/cursos/{curso}/calificaciones/subir'],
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
                "La ruta '{$nombre}' no usa la URI canónica esperada."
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
                "La ruta '{$nombre}' no usa la URI canónica esperada."
            );
        }
    }

    public function test_los_nombres_canonicos_de_diplomados_navegacion_usan_su_uri_canonica(): void
    {
        $esperadas = [
            'diplomados.ofertas.index' => ['GET', 'diplomados/ofertas'],
            'diplomados.docente.cursos.index' => ['GET', 'diplomados/docente/cursos'],
            'diplomados.docente.cursos.terminados' => ['GET', 'diplomados/docente/cursos/terminados'],
            'diplomados.docente.cursos.show' => ['GET', 'diplomados/docente/cursos/{diplomado}'],
            'diplomados.cursos.show' => ['GET', 'diplomados/cursos/{diplomado}'],
            'diplomados.instructor.cursos.index' => ['GET', 'diplomados/instructor/cursos'],
            'diplomados.instructor.cursos.terminados' => ['GET', 'diplomados/instructor/cursos/terminados'],
            'diplomados.instructor.cursos.show' => ['GET', 'diplomados/instructor/cursos/{diplomado}'],
            'diplomados.modulos.show' => ['GET', 'diplomados/modulos/{modulo}'],
            'diplomados.calificaciones.update' => ['POST', 'diplomados/calificaciones'],
            'diplomados.cursos.docentes.index' => ['GET', 'diplomados/cursos/{diplomado}/docentes'],
            'diplomados.constancias.show' => ['GET', 'diplomados/constancias/{diplomado}/{participante}/{tipo}'],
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
                "La ruta '{$nombre}' no usa la URI canónica esperada."
            );
        }
    }

    public function test_los_nombres_canonicos_de_diplomados_gestion_usan_su_uri_canonica(): void
    {
        $esperadas = [
            'diplomados.gestion.index' => ['GET', 'diplomados/gestion'],
            'diplomados.gestion.create' => ['GET', 'diplomados/gestion/create'],
            'diplomados.gestion.store' => ['POST', 'diplomados/gestion'],
            'diplomados.gestion.edit' => ['GET', 'diplomados/gestion/{diplomado}/edit'],
            'diplomados.gestion.update' => ['PUT', 'diplomados/gestion/{diplomado}'],
            'diplomados.gestion.destroy' => ['DELETE', 'diplomados/gestion/{diplomado}'],
            'diplomados.gestion.archivados' => ['GET', 'diplomados/gestion/archivados'],
            'diplomados.solicitudes.index' => ['GET', 'diplomados/solicitudes'],
            'diplomados.solicitudes.docente.store' => ['POST', 'diplomados/solicitudes/docente/{diplomado}'],
            'diplomados.solicitudes.instructor.store' => ['POST', 'diplomados/solicitudes/instructor/{diplomado}'],
            'diplomados.solicitudes.diplomado.index' => ['GET', 'diplomados/solicitudes/{diplomado}'],
            'diplomados.solicitudes.docente.aceptar' => ['PUT', 'diplomados/solicitudes/docente/{solicitud}/aceptar'],
            'diplomados.solicitudes.docente.negar' => ['PUT', 'diplomados/solicitudes/docente/{solicitud}/negar'],
            'diplomados.solicitudes.instructor.aceptar' => ['PUT', 'diplomados/solicitudes/instructor/{solicitud}/aceptar'],
            'diplomados.solicitudes.instructor.negar' => ['PUT', 'diplomados/solicitudes/instructor/{solicitud}/negar'],
            'diplomados.registros.store' => ['POST', 'diplomados/registros'],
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
                "La ruta '{$nombre}' no usa la URI canónica esperada."
            );
        }
    }

    public function test_los_nombres_canonicos_de_capacitacion_externa_usan_su_uri_canonica(): void
    {
        $esperadas = [
            'externa.registros.create' => ['GET', 'externa/registros/create'],
            'externa.registros.store' => ['POST', 'externa/registros'],
            'externa.registros.propios.index' => ['GET', 'externa/registros/propios'],
            'externa.registros.destroy' => ['DELETE', 'externa/registros/{registro}'],
            'externa.registros.index' => ['GET', 'externa/registros'],
            'externa.registros.filtrar' => ['GET', 'externa/registros/filtrar'],
            'externa.registros.actualizar_status' => ['PUT', 'externa/registros/{registro}/actualizar-status'],
            'externa.registros.actualizar_folio' => ['PUT', 'externa/registros/{registro}/actualizar-folio'],
            'externa.registros.actualizar_datos' => ['POST', 'externa/registros/{registro}/actualizar-datos'],
            'externa.constancias.show' => ['GET', 'externa/constancias/{registro}'],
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
                "La ruta '{$nombre}' no usa la URI canónica esperada."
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

    public function test_los_aliases_uri_de_encuestas_instructor_y_documentos_siguen_resolviendo(): void
    {
        $esperadas = [
            'legacy.encuestas.formulario' => ['GET', 'encuesta/{curso}'],
            'legacy.encuestas.store' => ['POST', 'encuesta'],
            'legacy.encuestas.resultados' => ['GET', 'encuestas/resultados/{curso}'],
            'legacy.cursos.pdf' => ['GET', 'curso/{curso}/pdf'],
            'legacy.cursos.constancias.show' => ['GET', 'curso/{curso}/constancia/{participante}'],
            'legacy.cursos.reconocimientos.instructor' => ['GET', 'curso/{curso}/reconocimiento-instructor/{instructor}'],
            'legacy.cursos.ficha_tecnica.store' => ['POST', 'curso/{curso}/subir-ficha-tecnica'],
            'legacy.cursos.calificaciones.entregar' => ['GET', 'admin/entregar-calificacion/{curso}'],
            'legacy.cursos.calificaciones.devolver' => ['GET', 'admin/devolver-calificacion/{curso}'],
            'legacy.instructor.cursos.show' => ['GET', 'instructor/curso/{curso}'],
            'legacy.instructor.calificaciones.edit' => ['GET', 'instructor/calificar/{inscripcion}'],
            'legacy.instructor.calificaciones.update' => ['PUT', 'instructor/calificar/{inscripcion}'],
            'legacy.instructor.calificaciones.subir' => ['GET', 'instructor/subir-calificacion/{curso}'],
        ];

        foreach ($esperadas as $nombre => [$metodo, $uri]) {
            $this->assertTrue(Route::has($nombre), "Falta el alias URI '{$nombre}'.");

            $ruta = Route::getRoutes()->getByName($nombre);

            $this->assertContains($metodo, $ruta->methods());
            $this->assertSame($uri, $ruta->uri());
        }
    }

    public function test_los_aliases_uri_de_diplomados_siguen_resolviendo(): void
    {
        $esperadas = [
            'legacy.diplomados.ofertas.index' => ['GET', 'diplomados/oferta'],
            'legacy.diplomados.docente.cursos.index' => ['GET', 'diplomados/en-curso/docente'],
            'legacy.diplomados.docente.cursos.terminados' => ['GET', 'diplomados/terminados/docente'],
            'legacy.diplomados.docente.cursos.show' => ['GET', 'diplomados/detalle/participante/{diplomado}'],
            'legacy.diplomados.cursos.show' => ['GET', 'diplomados/detalle/{diplomado}'],
            'legacy.diplomados.instructor.cursos.index' => ['GET', 'diplomados/en-curso/instructor'],
            'legacy.diplomados.instructor.cursos.terminados' => ['GET', 'diplomados/terminados/instructor'],
            'legacy.diplomados.instructor.cursos.show' => ['GET', 'diplomados/detalle/instructor/{diplomado}'],
            'legacy.diplomados.modulos.show' => ['GET', 'diplomados/modulo/detalle/{modulo}'],
            'legacy.diplomados.calificaciones.update' => ['POST', 'diplomados/calificar/participante'],
            'legacy.diplomados.cursos.docentes.index' => ['GET', 'diplomados/docentes-inscritos/{diplomado}'],
            'legacy.diplomados.constancias.show' => ['GET', 'diplomados/constancia/{diplomado}/{participante}/{tipo}'],
            'legacy.diplomados.gestion.index' => ['GET', 'diplomados/diplomados'],
            'legacy.diplomados.gestion.create' => ['GET', 'diplomados/diplomados/crear'],
            'legacy.diplomados.gestion.store' => ['POST', 'diplomados/diplomados'],
            'legacy.diplomados.gestion.edit' => ['GET', 'diplomados/diplomados/{diplomado}/editar'],
            'legacy.diplomados.gestion.update' => ['PUT', 'diplomados/diplomados/{diplomado}'],
            'legacy.diplomados.gestion.destroy' => ['DELETE', 'diplomados/diplomados/{diplomado}'],
            'legacy.diplomados.gestion.archivados' => ['GET', 'diplomados/diplomados/archivados'],
            'legacy.diplomados.gestion.restaurar' => ['PUT', 'diplomados/diplomados/{diplomado}/restaurar'],
            'legacy.diplomados.gestion.purgar' => ['DELETE', 'diplomados/diplomados/{diplomado}/purgar'],
            'legacy.diplomados.modulos.create' => ['GET', 'diplomados/modulos/crear/{diplomado}'],
            'legacy.diplomados.modulos.edit' => ['GET', 'diplomados/modulos/{modulo}/editar'],
            'legacy.diplomados.solicitar_docente_oferta.store' => ['POST', 'diplomados/solicitar-docente/{diplomado}'],
            'legacy.diplomados.solicitar_instructor_oferta.store' => ['POST', 'diplomados/solicitar-instructor/{diplomado}'],
            'legacy.diplomados.solicitudes.docente.aceptar' => ['PUT', 'diplomados/solicitud-docente/aceptar/{solicitud}'],
            'legacy.diplomados.solicitudes.docente.negar' => ['PUT', 'diplomados/solicitud-docente/negar/{solicitud}'],
            'legacy.diplomados.solicitudes.instructor.aceptar' => ['PUT', 'diplomados/solicitud-instructor/aceptar/{solicitud}'],
            'legacy.diplomados.solicitudes.instructor.negar' => ['PUT', 'diplomados/solicitud-instructor/negar/{solicitud}'],
            'legacy.diplomados.registros.store' => ['POST', 'diplomados/guardar-registro'],
        ];

        foreach ($esperadas as $nombre => [$metodo, $uri]) {
            $this->assertTrue(Route::has($nombre), "Falta el alias URI '{$nombre}'.");

            $ruta = Route::getRoutes()->getByName($nombre);

            $this->assertContains($metodo, $ruta->methods());
            $this->assertSame($uri, $ruta->uri());
        }
    }

    public function test_los_aliases_uri_de_capacitacion_externa_siguen_resolviendo(): void
    {
        $esperadas = [
            'legacy.externa.registros.create' => ['GET', 'externa/formulario'],
            'legacy.externa.registros.store' => ['POST', 'externa/store'],
            'legacy.externa.registros.propios.index' => ['GET', 'externa/mis-capacitaciones'],
            'legacy.externa.registros.destroy' => ['DELETE', 'externa/eliminar/{registro}'],
            'legacy.externa.registros.index' => ['GET', 'externa/datos'],
            'legacy.externa.registros.filtrar' => ['GET', 'externa/filtrar'],
            'legacy.externa.registros.actualizar_status' => ['PUT', 'externa/actualizar-status/{registro}'],
            'legacy.externa.registros.actualizar_folio' => ['PUT', 'externa/actualizar-folio/{registro}'],
            'legacy.externa.registros.actualizar_datos' => ['POST', 'externa/actualizar-datos/{registro}'],
            'legacy.externa.constancias.show' => ['GET', 'externa/constancia/{registro}'],
            'legacy.capacitacionesext.create' => ['GET', 'capacitacionesext/crear'],
            'legacy.capacitacionesext.store' => ['POST', 'capacitacionesext'],
            'legacy.capacitacionesext.destroy' => ['DELETE', 'capacitacionesext/{registro}'],
            'legacy.capacitacionesext.index' => ['GET', 'capacitacionesext'],
            'legacy.capacitacionesext.filtrar' => ['GET', 'capacitacionesext/filtrar'],
            'legacy.capacitacionesext.actualizarStatus' => ['PUT', 'capacitacionesext/actualizar-status/{registro}'],
            'legacy.capacitacionesext.actualizarFolio' => ['PUT', 'capacitacionesext/actualizar-folio/{registro}'],
            'legacy.capacitacionesext.actualizarDatos' => ['POST', 'capacitacionesext/actualizar-datos/{registro}'],
            'legacy.capacitacionesext.constancia' => ['GET', 'capacitacionesext/constancia/{registro}'],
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
