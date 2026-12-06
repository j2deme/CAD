<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Renombres aplicados
    |--------------------------------------------------------------------------
    |
    | Mapa de nombre legacy => nombre canónico, solo como registro de la
    | transición. Laravel conserva una sola ruta por método + URI y
    | refreshNameLookups() descarta los nombres previos, así que dos
    | definiciones con la misma URI no pueden conservar ambos nombres.
    |
    | Para estos renombres todos los consumidores eran internos y las URIs no
    | cambiaron: se actualizaron las referencias en el mismo cambio. Si en el
    | futuro un nombre legacy necesita seguir resolviendo para consumidores
    | externos o dinámicos, se implementará un resolvedor explícito y se
    | declarará en `route_names`.
    |
    */

    'renamed' => [
        'register_user' => 'usuarios.create',
        'store_user' => 'usuarios.store',
        'usuario.edit' => 'usuarios.edit',
        'user.update' => 'usuarios.update',
        'usuario.activar' => 'usuarios.activar',
        'usuario.desactivar' => 'usuarios.desactivar',
        'usuario_datos.index' => 'usuarios.show',

        'iniciar_cursos.update' => 'cursos.iniciar',
        'terminar_cursos.update' => 'cursos.terminar',
        'curso_participante.store' => 'inscripciones.store',
        'curso_participante.destroy' => 'inscripciones.destroy',
        'cursos_cursando.index' => 'cursos.cursando.index',
        'cursos_terminados.index' => 'cursos.terminados.index',
        'cursos_terminados.show' => 'cursos.terminados.show',
        'cursos_disponibles.index' => 'cursos.disponibles.index',
        'cursos_estadisticas.index' => 'cursos.estadisticas.index',
        'cursos_estadisticas.show' => 'cursos.estadisticas.show',
        'admin.entregar_calificacion' => 'cursos.calificaciones.entregar',
        'admin.devolver_calificacion' => 'cursos.calificaciones.devolver',
        'curso.pdf' => 'cursos.pdf',
        'curso.constancia' => 'cursos.constancias.show',
        'curso.reconocimiento.instructor' => 'cursos.reconocimientos.instructor',
        'curso.subir_fichatecnica' => 'cursos.ficha_tecnica.store',

        'encuesta.formulario' => 'encuestas.formulario',
        'encuesta.store' => 'encuestas.store',
        'encuesta.resultados' => 'encuestas.resultados',
        'instructor.index' => 'instructor.cursos.index',
        'instructor.show' => 'instructor.cursos.show',
        'instructor.edit' => 'instructor.calificaciones.edit',
        'instructor.update' => 'instructor.calificaciones.update',
        'instructor.subir_calificacion' => 'instructor.calificaciones.subir',

        'admin_solicitarcursos.index' => 'solicitudes.index',
        'negar_solicitud.update' => 'solicitudes.negar',
        'solicitarcursos.show' => 'solicitudes.show',
        'solicitarcursos.create' => 'solicitudes.create',
        'solicitarcursos.store' => 'solicitudes.store',
        'jefe_solicitarcursos.index' => 'solicitudes.propias.index',
        'solicitarcursos.destroy' => 'solicitudes.destroy',

        'diplomados.oferta' => 'diplomados.ofertas.index',
        'diplomados.curso_docente' => 'diplomados.docente.cursos.index',
        'diplomados.terminado_docente' => 'diplomados.docente.cursos.terminados',
        'diplomados.detalles_participante' => 'diplomados.docente.cursos.show',
        'diplomados.detalle' => 'diplomados.cursos.show',
        'diplomados.curso_instructor' => 'diplomados.instructor.cursos.index',
        'diplomados.terminado_instructor' => 'diplomados.instructor.cursos.terminados',
        'diplomados.detalles_instructor' => 'diplomados.instructor.cursos.show',
        'diplomados.detalle.modulo.participantes' => 'diplomados.modulos.show',
        'diplomados.actualizar.calificacion.modulo.participante' => 'diplomados.calificaciones.update',
        'diplomados.docentes_inscritos' => 'diplomados.cursos.docentes.index',
        'diplomados.constancia' => 'diplomados.constancias.show',
        'diplomados.diplomados.index' => 'diplomados.gestion.index',
        'diplomados.diplomados.create' => 'diplomados.gestion.create',
        'diplomados.diplomados.store' => 'diplomados.gestion.store',
        'diplomados.diplomados.edit' => 'diplomados.gestion.edit',
        'diplomados.diplomados.update' => 'diplomados.gestion.update',
        'diplomados.diplomados.destroy' => 'diplomados.gestion.destroy',
        'diplomados.solicitudes_diplomado.index' => 'diplomados.solicitudes.diplomado.index',
        'diplomados.solicitudes_aceptar_docente' => 'diplomados.solicitudes.docente.aceptar',
        'diplomados.solicitudes_negar_docente' => 'diplomados.solicitudes.docente.negar',
        'diplomados.solicitudes_aceptar_instructor' => 'diplomados.solicitudes.instructor.aceptar',
        'diplomados.solicitudes_negar_instructor' => 'diplomados.solicitudes.instructor.negar',
        'diplomados.guardarRegistro' => 'diplomados.registros.store',

        'externa.formulario' => 'externa.registros.create',
        'externa.store' => 'externa.registros.store',
        'externa.mis_capacitaciones' => 'externa.registros.propios.index',
        'externa.destroy' => 'externa.registros.destroy',
        'externa.datos' => 'externa.registros.index',
        'externa.filtrar' => 'externa.registros.filtrar',
        'externa.actualizar.status' => 'externa.registros.actualizar_status',
        'externa.actualizar.folio' => 'externa.registros.actualizar_folio',
        'externa.actualizarDatos' => 'externa.registros.actualizar_datos',
        'externa.constancia' => 'externa.constancias.show',
    ],

    /*
    |--------------------------------------------------------------------------
    | Aliases de nombre con resolvedor explícito
    |--------------------------------------------------------------------------
    |
    | Vacío por ahora. Se usará solo si un consumidor externo o dinámico
    | obliga a conservar un nombre anterior.
    |
    */

    'route_names' => [],

    /*
    |--------------------------------------------------------------------------
    | Aliases de URI
    |--------------------------------------------------------------------------
    |
    | Mapa de URI antigua => URI canónica. Se poblará en la fase 2
    | (normalización de URIs) y alimentará la telemetría de rutas legacy.
    |
    */

    'uris' => [
        '/usuario/editar/{id}' => '/usuarios/{usuario}/edit',
        '/usuario/{usuario}' => '/usuarios/{usuario}',
        '/usuario/{id}/Activar' => '/usuarios/{usuario}/activar',
        '/usuario/{id}/desactivar' => '/usuarios/{usuario}/desactivar',
        '/usuarios/datos/{id}' => '/usuarios/{usuario}',
        '/Solicitudes' => '/solicitudes',
        '/solicitud/negar/{id}' => '/solicitudes/{solicitud}/negar',
        '/SolicitudCurso/{id}' => '/solicitudes/{solicitud}',
        '/SolicitarCursos' => '/solicitudes/create',
        '/MisSolicitudes' => '/solicitudes/propias',
        '/SolicitarCursos/{id}' => '/solicitudes/{solicitud}',
    ],

];
