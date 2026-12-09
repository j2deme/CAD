<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EncuestaController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\DocumentacionController;
use App\Http\Controllers\CursoController;
use App\Http\Controllers\SolicitarCursoController;
use App\Http\Controllers\PeriodoController;
use App\Http\Controllers\CursoParticipanteController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DepartamentoController;
use App\Http\Controllers\InstructorController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\DiplomadosController;
use App\Http\Controllers\ModuloController;
use App\Http\Controllers\SolicitudesController;
use App\Http\Controllers\SolicitudInstructorController;
use App\Http\Controllers\ConstanciaCursoController;
use App\Http\Controllers\ConstanciaDiplomadoController;
use App\Http\Controllers\VerificacionPublicaController;
use App\Models\Instructor;
use App\Models\User;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', [InicioController::class, 'home'])->name('home');

Route::get('/inicio', [InicioController::class,'index'])->middleware('auth')->name('inicio');

Route::middleware('auth')->group(function () {

    // Documentación operativa
    Route::get('/documentacion', [DocumentacionController::class, 'index'])->name('documentacion.index');

    // Perfil
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Encuesta
    Route::get('/encuestas/{curso}', [EncuestaController::class, 'formulario'])->name('encuestas.formulario');
    Route::post('/encuestas', [EncuestaController::class, 'store'])->name('encuestas.store');

    // Compatibilidad de URIs: encuestas.
    Route::get('/encuesta/{curso}', [EncuestaController::class, 'redirectFormularioLegacy'])->name('legacy.encuestas.formulario');
    Route::post('/encuesta', [EncuestaController::class, 'store'])->name('legacy.encuestas.store');

    // Cursos participantes
    Route::get('/cursos/disponibles', [CursoController::class, 'docente_index'])->name('cursos.disponibles.index');
    Route::get('/cursos/cursando', [CursoParticipanteController::class, 'cursando_index'])->name('cursos.cursando.index');
    Route::get('/cursos/terminados', [CursoParticipanteController::class, 'terminados_index'])->name('cursos.terminados.index');
    Route::get('/cursos/terminados/{curso}', [CursoParticipanteController::class, 'show'])->name('cursos.terminados.show');
    Route::post('/inscripciones', [CursoParticipanteController::class, 'store'])->name('inscripciones.store');

    Route::delete('/inscripciones/{participante}', [CursoParticipanteController::class, 'destroy'])->name('inscripciones.destroy');

});

Route::middleware(['auth', 'role:admin,CAD'])->group(function (){

    // Usuarios
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('usuarios.create');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('usuarios.store');
    Route::get('/usuarios/{usuario}/edit', [UsuarioController::class, 'edit'])->name('usuarios.edit');
    Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
    Route::put('/usuarios/{usuario}/activar', [UsuarioController::class, 'activar'])->name('usuarios.activar');
    Route::put('/usuarios/{usuario}/desactivar', [UsuarioController::class, 'desactivar'])->name('usuarios.desactivar');

    // DNC
    Route::get('/solicitudes', [SolicitarCursoController::class, 'admin_index'])->name('solicitudes.index');
    Route::put('/solicitudes/{solicitud}/negar', [SolicitarCursoController::class, 'negar'])->name('solicitudes.negar');

    // Cursos
    Route::get('/cursos/registrar/{solicitud}', [CursoController::class, 'create'])->name('cursos.create');
    Route::post('/cursos', [CursoController::class, 'store'])->name('cursos.store');
    Route::get('/cursos/{curso}/edit', [CursoController::class, 'edit'])->name('cursos.edit');
    Route::put('/cursos/{curso}', [CursoController::class, 'update'])->name('cursos.update');
    Route::put('/cursos/{curso}/terminar', [CursoController::class, 'terminar_curso'])->name('cursos.terminar');
    Route::put('/cursos/{curso}/iniciar', [CursoController::class, 'iniciar_curso'])->name('cursos.iniciar');
    Route::delete('/cursos/{curso}', [CursoController::class, 'destroy'])->name('cursos.destroy');

    Route::get('/cursos/{curso}/calificaciones/entregar', [CursoController::class, 'entregar_calificaciones'])->name('cursos.calificaciones.entregar');
    Route::get('/cursos/{curso}/calificaciones/devolver', [CursoController::class, 'devolver_calificaciones'])->name('cursos.calificaciones.devolver');

    Route::get('/cursos/{curso}/pdf', [CursoController::class, 'generarPDF'])->name('cursos.pdf');
    Route::get('/cursos/estadisticas', [CursoController::class, 'estadisticas_index'])->name('cursos.estadisticas.index');
    Route::get('/cursos/estadisticas/{anio}', [CursoController::class, 'estadisticas_show'])->name('cursos.estadisticas.show');

    // Constancias de Cursos
    Route::get('/cursos/{curso}/constancias/{participante}', [ConstanciaCursoController::class, 'generarPDF'])->name('cursos.constancias.show');
    Route::get('/cursos/{curso}/reconocimientos/instructor/{instructor}', [ConstanciaCursoController::class, 'generarReconocimientoInstructor'])->name('cursos.reconocimientos.instructor');


    //Encuesta
    Route::get('/encuestas/{curso}/resultados', [EncuestaController::class, 'resultados'])->name('encuestas.resultados');

    // Compatibilidad de URIs: documentos de curso y encuestas.
    Route::get('/encuestas/resultados/{curso}', [EncuestaController::class, 'redirectResultadosLegacy'])->name('legacy.encuestas.resultados');
    Route::get('/admin/entregar-calificacion/{curso}', [CursoController::class, 'redirectEntregarLegacy'])->name('legacy.cursos.calificaciones.entregar');
    Route::get('/admin/devolver-calificacion/{curso}', [CursoController::class, 'redirectDevolverLegacy'])->name('legacy.cursos.calificaciones.devolver');
    Route::get('/curso/{curso}/pdf', [CursoController::class, 'redirectPdfLegacy'])->name('legacy.cursos.pdf');
    Route::get('/curso/{curso}/constancia/{participante}', [CursoController::class, 'redirectConstanciaLegacy'])->name('legacy.cursos.constancias.show');
    Route::get('/curso/{curso}/reconocimiento-instructor/{instructor}', [CursoController::class, 'redirectReconocimientoLegacy'])->name('legacy.cursos.reconocimientos.instructor');
});

Route::middleware(['auth', 'role:Jefe departamento,admin,CAD'])->group(function (){
    // DNC
    Route::get('/solicitudes/{solicitud}', [SolicitarCursoController::class, 'show'])->name('solicitudes.show');
});

Route::middleware(['auth', 'role:Jefe departamento'])->group(function (){

    // DNC
    Route::get('/solicitudes/create', [SolicitarCursoController::class, 'create'])->name('solicitudes.create');
    Route::post('/solicitudes', [SolicitarCursoController::class, 'store'])->name('solicitudes.store');
    Route::get('/solicitudes/propias', [SolicitarCursoController::class, 'jefe_departamento_index'])->name('solicitudes.propias.index');
    Route::delete('/solicitudes/{solicitud}', [SolicitarCursoController::class, 'destroy'])->name('solicitudes.destroy');
});

Route::middleware(['auth', 'role:admin,CAD,Jefe departamento,Subdirector Academico'])->group(function () {

    // Usuarios
    Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
    Route::get('/usuarios/{usuario}', [UsuarioController::class, 'show'])->name('usuarios.show');

    // Cursos
    Route::get('/cursos', [CursoController::class, 'index'])->name('cursos.index');
    Route::get('/cursos/{curso}', [CursoController::class, 'show'])->name('cursos.show');

    // Periodos
    Route::resource('periodos', PeriodoController::class);

    // Departamentos
    Route::resource('departamentos', DepartamentoController::class);
});

Route::middleware(['auth', 'role:Instructor'])->group(function (){

    // Instructores
    //Route::resource('instructor', InstructorController::class);

    Route::get('/instructor/cursos', [InstructorController::class, 'index'])->name('instructor.cursos.index');
    Route::get('/instructor/cursos/{curso}', [InstructorController::class, 'show'])->name('instructor.cursos.show');
    Route::get('/instructor/calificaciones/{inscripcion}/edit', [InstructorController::class, 'edit'])->name('instructor.calificaciones.edit');
    Route::put('/instructor/calificaciones/{inscripcion}', [InstructorController::class, 'update'])->name('instructor.calificaciones.update');
    Route::get('/instructor/cursos/{curso}/calificaciones/subir', [InstructorController::class, 'subir_calificaciones'])->name('instructor.calificaciones.subir');
    Route::post('/cursos/{curso}/ficha-tecnica', [InstructorController::class, 'subir_fichatecnica'])->name('cursos.ficha_tecnica.store');

    // Compatibilidad de URIs: instructor.
    Route::get('/instructor/curso/{curso}', [InstructorController::class, 'redirectShowLegacy'])->name('legacy.instructor.cursos.show');
    Route::get('/instructor/calificar/{inscripcion}', [InstructorController::class, 'redirectEditLegacy'])->name('legacy.instructor.calificaciones.edit');
    Route::put('/instructor/calificar/{inscripcion}', [InstructorController::class, 'update'])->name('legacy.instructor.calificaciones.update');
    Route::get('/instructor/subir-calificacion/{curso}', [InstructorController::class, 'redirectSubirLegacy'])->name('legacy.instructor.calificaciones.subir');
    Route::post('/curso/{curso}/subir-ficha-tecnica', [InstructorController::class, 'subir_fichatecnica'])->name('legacy.cursos.ficha_tecnica.store');
});

// =====================================================
// RUTAS DEL MÓDULO DE CAPACITACIÓN EXTERNA
// =====================================================

Route::middleware('auth')->group(function () {
    // Rutas principales del módulo externo
    Route::prefix('externa')->name('externa.')->group(function () {
        // Vista principal del módulo externo
        Route::get('/', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'dashboard'])->name('index');

        // Captura y consulta propia (cualquier usuario autenticado)
        Route::get('/registros/create', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'create'])->name('registros.create');
        Route::post('/registros', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'store'])->name('registros.store');
        Route::get('/registros/propios', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'mis_capacitaciones'])->name('registros.propios.index');
        Route::delete('/registros/{registro}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'destroy'])->name('registros.destroy');

        // Revisión global (coordinación y dirección)
        Route::middleware(['role:admin,CAD,Jefe departamento,Subdirector Academico'])->group(function () {
            Route::get('/registros', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'index'])->name('registros.index');
            Route::get('/registros/filtrar', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'filtrar'])->name('registros.filtrar');
        });

        // Validación y constancias (coordinación de capacitación)
        Route::middleware(['role:admin,CAD'])->group(function () {
            Route::put('/registros/{registro}/actualizar-status', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'actualizarStatus'])->name('registros.actualizar_status');
            Route::put('/registros/{registro}/actualizar-folio', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'actualizarFolio'])->name('registros.actualizar_folio');
            Route::post('/registros/{registro}/actualizar-datos', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'actualizarDatos'])->name('registros.actualizar_datos');
            Route::get('/constancias/{registro}', [App\Http\Controllers\ConstanciaController::class, 'generarPDF'])->name('constancias.show');
        });
    });

    // Compatibilidad de URIs: capacitación externa.
    Route::get('/externa/formulario', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'redirectCreateLegacy'])->name('legacy.externa.registros.create');
    Route::post('/externa/store', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'store'])->name('legacy.externa.registros.store');
    Route::get('/externa/mis-capacitaciones', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'redirectPropiosLegacy'])->name('legacy.externa.registros.propios.index');
    Route::delete('/externa/eliminar/{registro}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'destroy'])->name('legacy.externa.registros.destroy');

    Route::middleware(['role:admin,CAD,Jefe departamento,Subdirector Academico'])->group(function () {
        Route::get('/externa/datos', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'redirectIndexLegacy'])->name('legacy.externa.registros.index');
        Route::get('/externa/filtrar', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'redirectFiltrarLegacy'])->name('legacy.externa.registros.filtrar');
    });

    Route::middleware(['role:admin,CAD'])->group(function () {
        Route::put('/externa/actualizar-status/{registro}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'actualizarStatus'])->name('legacy.externa.registros.actualizar_status');
        Route::put('/externa/actualizar-folio/{registro}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'actualizarFolio'])->name('legacy.externa.registros.actualizar_folio');
        Route::post('/externa/actualizar-datos/{registro}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'actualizarDatos'])->name('legacy.externa.registros.actualizar_datos');
        Route::get('/externa/constancia/{registro}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'redirectConstanciaLegacy'])->name('legacy.externa.constancias.show');
    });
});

// =====================================================
// RUTAS DEL MÓDULO DE DIPLOMADOS
// =====================================================

// Asignación de números de registro: solo coordinación de diplomados
Route::middleware(['auth', 'role:admin,CAD'])->group(function () {
    Route::post('/diplomados/registros', [DiplomadosController::class, 'guardarRegistro'])
        ->name('diplomados.registros.store');

    // Compatibilidad de URI: /diplomados/guardar-registro.
    Route::post('/diplomados/guardar-registro', [DiplomadosController::class, 'guardarRegistro'])
        ->name('legacy.diplomados.registros.store');
});

Route::middleware('auth')->group(function () {
    // Rutas principales del módulo de diplomados
    Route::prefix('diplomados')->name('diplomados.')->group(function () {
        // Vista principal del módulo de diplomados
        Route::get('/', [DiplomadosController::class, 'dashboard'])->name('index');

        // Ofertas de diplomados (visible para todos)
        Route::get('/ofertas', [DiplomadosController::class, 'mostrarOferta'])->name('ofertas.index');

        // Solicitudes generales
        Route::get('/solicitudes', [SolicitudesController::class, 'solicitudes'])->name('solicitudes.index');

        // Solicitudes para participantes (docentes)
        Route::post('/solicitudes/docente/{diplomado}', [SolicitudesController::class, 'solicitar_Docente_Oferta'])->name('solicitudes.docente.store');
        Route::post('/solicitudes/instructor/{diplomado}', [SolicitudesController::class, 'solicitar_instructor_Oferta'])->name('solicitudes.instructor.store');

        // Diplomados en curso y terminados para participantes (docentes)
        Route::get('/docente/cursos', [DiplomadosController::class, 'curso_docente'])->name('docente.cursos.index');
        Route::get('/docente/cursos/terminados', [DiplomadosController::class, 'terminado_docente'])->name('docente.cursos.terminados');
        Route::get('/docente/cursos/{diplomado}', [DiplomadosController::class, 'detalles_participante'])->name('docente.cursos.show');

        // Detalle general de diplomados (disponible para todos)
        Route::get('/cursos/{diplomado}', [DiplomadosController::class, 'detalles'])->name('cursos.show');

        // Rutas para instructores
        Route::middleware(['role:Instructor'])->group(function () {
            Route::get('/instructor/cursos', [DiplomadosController::class, 'curso_instructor'])->name('instructor.cursos.index');
            Route::get('/instructor/cursos/terminados', [DiplomadosController::class, 'terminado_instructor'])->name('instructor.cursos.terminados');
            Route::get('/instructor/cursos/{diplomado}', [DiplomadosController::class, 'detalles_instructor'])->name('instructor.cursos.show');
            Route::get('/modulos/{modulo}', [ModuloController::class, 'detalles_modulo'])->name('modulos.show');
            Route::post('/calificaciones', [ModuloController::class, 'actualizar_calificacion_participante'])->name('calificaciones.update');
        });

        // Rutas administrativas (admin, CAD, Jefe departamento, Subdirector)
        Route::middleware(['role:admin,CAD,Jefe departamento,Subdirector Academico'])->group(function () {
            // Gestión de diplomados
            Route::get('/gestion', [DiplomadosController::class, 'index'])->name('gestion.index');
            Route::get('/gestion/create', [DiplomadosController::class, 'create'])->name('gestion.create');
            Route::post('/gestion', [DiplomadosController::class, 'store'])->name('gestion.store');
            Route::get('/gestion/{diplomado}/edit', [DiplomadosController::class, 'edit'])->name('gestion.edit');
            Route::put('/gestion/{diplomado}', [DiplomadosController::class, 'update'])->name('gestion.update');
            Route::delete('/gestion/{diplomado}', [DiplomadosController::class, 'destroy'])->name('gestion.destroy');
            Route::get('/gestion/archivados', [DiplomadosController::class, 'archivados'])->name('gestion.archivados');
            Route::put('/gestion/{diplomado}/restaurar', [DiplomadosController::class, 'restaurar'])->name('gestion.restaurar');
            Route::delete('/gestion/{diplomado}/purgar', [DiplomadosController::class, 'purgar'])->name('gestion.purgar');

            // Gestión de módulos
            Route::get('/modulos/create/{diplomado}', [ModuloController::class, 'create'])->name('modulos.create');
            Route::post('/modulos', [ModuloController::class, 'store'])->name('modulos.store');
            Route::get('/modulos/{modulo}/edit', [ModuloController::class, 'edit'])->name('modulos.edit');
            Route::put('/modulos/{modulo}', [ModuloController::class, 'update'])->name('modulos.update');

            // Gestión de solicitudes
            Route::get('/solicitudes/{diplomado}', [SolicitudesController::class, 'index'])->name('solicitudes.diplomado.index');
            Route::put('/solicitudes/docente/{solicitud}/aceptar', [SolicitudesController::class, 'aceptar_docente'])->name('solicitudes.docente.aceptar');
            Route::put('/solicitudes/docente/{solicitud}/negar', [SolicitudesController::class, 'negar_docente'])->name('solicitudes.docente.negar');
            Route::put('/solicitudes/instructor/{solicitud}/aceptar', [SolicitudesController::class, 'aceptar_instructor'])->name('solicitudes.instructor.aceptar');
            Route::put('/solicitudes/instructor/{solicitud}/negar', [SolicitudesController::class, 'negar_instructor'])->name('solicitudes.instructor.negar');
        });

        // Rutas exclusivas para admin y CAD
        Route::middleware(['role:admin,CAD'])->group(function () {
            // Docentes inscritos por diplomado
            Route::get('/cursos/{diplomado}/docentes', [DiplomadosController::class, 'docentesInscritos'])->name('cursos.docentes.index');

            // Constancias de diplomados
            Route::get('/constancias/{diplomado}/{participante}/{tipo}', [ConstanciaDiplomadoController::class, 'generarPDF'])->name('constancias.show');
        });
    });
});

// Compatibilidad de URIs del módulo de diplomados: nomenclatura anterior.
Route::middleware('auth')->group(function () {
    Route::get('/diplomados/oferta', [DiplomadosController::class, 'redirectOfertaLegacy'])->name('legacy.diplomados.ofertas.index');
    Route::post('/diplomados/solicitar-docente/{diplomado}', [SolicitudesController::class, 'solicitar_Docente_Oferta'])->name('legacy.diplomados.solicitar_docente_oferta.store');
    Route::post('/diplomados/solicitar-instructor/{diplomado}', [SolicitudesController::class, 'solicitar_instructor_Oferta'])->name('legacy.diplomados.solicitar_instructor_oferta.store');

    Route::get('/diplomados/en-curso/docente', [DiplomadosController::class, 'redirectCursoDocenteLegacy'])->name('legacy.diplomados.docente.cursos.index');
    Route::get('/diplomados/terminados/docente', [DiplomadosController::class, 'redirectTerminadoDocenteLegacy'])->name('legacy.diplomados.docente.cursos.terminados');
    Route::get('/diplomados/detalle/participante/{diplomado}', [DiplomadosController::class, 'redirectDetalleParticipanteLegacy'])->name('legacy.diplomados.docente.cursos.show');
    Route::get('/diplomados/detalle/{diplomado}', [DiplomadosController::class, 'redirectDetalleLegacy'])->name('legacy.diplomados.cursos.show');
});

Route::middleware(['auth', 'role:Instructor'])->group(function () {
    Route::get('/diplomados/en-curso/instructor', [DiplomadosController::class, 'redirectCursoInstructorLegacy'])->name('legacy.diplomados.instructor.cursos.index');
    Route::get('/diplomados/terminados/instructor', [DiplomadosController::class, 'redirectTerminadoInstructorLegacy'])->name('legacy.diplomados.instructor.cursos.terminados');
    Route::get('/diplomados/detalle/instructor/{diplomado}', [DiplomadosController::class, 'redirectDetalleInstructorLegacy'])->name('legacy.diplomados.instructor.cursos.show');
    Route::get('/diplomados/modulo/detalle/{modulo}', [DiplomadosController::class, 'redirectModuloLegacy'])->name('legacy.diplomados.modulos.show');
    Route::post('/diplomados/calificar/participante', [ModuloController::class, 'actualizar_calificacion_participante'])->name('legacy.diplomados.calificaciones.update');
});

Route::middleware(['auth', 'role:admin,CAD,Jefe departamento,Subdirector Academico'])->group(function () {
    Route::get('/diplomados/diplomados', [DiplomadosController::class, 'redirectGestionLegacy'])->name('legacy.diplomados.gestion.index');
    Route::get('/diplomados/diplomados/crear', [DiplomadosController::class, 'redirectGestionCreateLegacy'])->name('legacy.diplomados.gestion.create');
    Route::post('/diplomados/diplomados', [DiplomadosController::class, 'store'])->name('legacy.diplomados.gestion.store');
    Route::get('/diplomados/diplomados/archivados', [DiplomadosController::class, 'redirectArchivadosLegacy'])->name('legacy.diplomados.gestion.archivados');
    Route::get('/diplomados/diplomados/{diplomado}/editar', [DiplomadosController::class, 'redirectGestionEditLegacy'])->name('legacy.diplomados.gestion.edit');
    Route::put('/diplomados/diplomados/{diplomado}', [DiplomadosController::class, 'update'])->name('legacy.diplomados.gestion.update');
    Route::delete('/diplomados/diplomados/{diplomado}', [DiplomadosController::class, 'destroy'])->name('legacy.diplomados.gestion.destroy');
    Route::put('/diplomados/diplomados/{diplomado}/restaurar', [DiplomadosController::class, 'restaurar'])->name('legacy.diplomados.gestion.restaurar');
    Route::delete('/diplomados/diplomados/{diplomado}/purgar', [DiplomadosController::class, 'purgar'])->name('legacy.diplomados.gestion.purgar');

    Route::get('/diplomados/modulos/crear/{diplomado}', [DiplomadosController::class, 'redirectModuloCreateLegacy'])->name('legacy.diplomados.modulos.create');
    Route::get('/diplomados/modulos/{modulo}/editar', [DiplomadosController::class, 'redirectModuloEditLegacy'])->name('legacy.diplomados.modulos.edit');

    Route::put('/diplomados/solicitud-docente/aceptar/{solicitud}', [SolicitudesController::class, 'aceptar_docente'])->name('legacy.diplomados.solicitudes.docente.aceptar');
    Route::put('/diplomados/solicitud-docente/negar/{solicitud}', [SolicitudesController::class, 'negar_docente'])->name('legacy.diplomados.solicitudes.docente.negar');
    Route::put('/diplomados/solicitud-instructor/aceptar/{solicitud}', [SolicitudesController::class, 'aceptar_instructor'])->name('legacy.diplomados.solicitudes.instructor.aceptar');
    Route::put('/diplomados/solicitud-instructor/negar/{solicitud}', [SolicitudesController::class, 'negar_instructor'])->name('legacy.diplomados.solicitudes.instructor.negar');
});

Route::middleware(['auth', 'role:admin,CAD'])->group(function () {
    Route::get('/diplomados/docentes-inscritos/{diplomado}', [DiplomadosController::class, 'redirectDocentesLegacy'])->name('legacy.diplomados.cursos.docentes.index');
    Route::get('/diplomados/constancia/{diplomado}/{participante}/{tipo}', [DiplomadosController::class, 'redirectConstanciaLegacy'])->name('legacy.diplomados.constancias.show');
});

// Compatibilidad de URIs normalizadas: usuarios, solicitudes DNC y cursos.
// Cada alias conserva su URI y su método, pero aplica el mismo control de
// acceso que su ruta vigente para no abrir accesos ya restringidos.

// Inscripciones y consultas propias: cualquier usuario autenticado.
Route::middleware('auth')->group(function () {
    Route::get('/CursosCursando', [CursoParticipanteController::class, 'redirectCursandoLegacy'])->name('legacy.cursos.cursando');
    Route::get('/CursosDisponibles', [CursoController::class, 'redirectDisponiblesLegacy'])->name('legacy.cursos.disponibles');
    Route::get('/CursosDocente', [CursoController::class, 'redirectDisponiblesLegacy'])->name('legacy.cursos.docente');
    Route::get('/CursosTerminados', [CursoParticipanteController::class, 'redirectTerminadosLegacy'])->name('legacy.cursos.terminados');
    Route::get('/CursoTerminado/{id}', [CursoParticipanteController::class, 'redirectTerminadoShowLegacy'])->name('legacy.cursos.terminados.show');

    Route::post('/CursoParticipante', [CursoParticipanteController::class, 'store'])->name('legacy.inscripciones.store');
    Route::delete('/CursoParticipante/{id}', [CursoParticipanteController::class, 'destroyLegacy'])->name('legacy.inscripciones.destroy');
});

// Consulta compartida: dirección, jefaturas y coordinación.
Route::middleware(['auth', 'role:admin,CAD,Jefe departamento,Subdirector Academico'])->group(function () {
    Route::get('/usuarios/datos/{id}', [UsuarioController::class, 'redirectShowLegacy'])->name('legacy.usuarios.show');
    Route::get('/Cursos', [CursoController::class, 'redirectIndexLegacy'])->name('legacy.cursos.index');
    Route::get('/Curso/{id}', [CursoController::class, 'redirectShowLegacy'])->name('legacy.cursos.show');
});

// Detalle de solicitud: jefaturas y coordinación.
Route::middleware(['auth', 'role:Jefe departamento,admin,CAD'])->group(function () {
    Route::get('/SolicitudCurso/{id}', [SolicitarCursoController::class, 'redirectShowLegacy'])->name('legacy.solicitudes.show');
});

// Gestión de solicitudes DNC: jefaturas de departamento.
Route::middleware(['auth', 'role:Jefe departamento'])->group(function () {
    Route::get('/SolicitarCursos', [SolicitarCursoController::class, 'redirectCreateLegacy'])->name('legacy.solicitudes.create');
    Route::get('/MisSolicitudes', [SolicitarCursoController::class, 'redirectOwnLegacy'])->name('legacy.solicitudes.propias');
    Route::delete('/SolicitarCursos/{id}', [SolicitarCursoController::class, 'destroy'])->name('legacy.solicitudes.destroy');
});

// Gestión administrativa: coordinación académica.
Route::middleware(['auth', 'role:admin,CAD'])->group(function () {
    Route::get('/usuario/editar/{id}', [UsuarioController::class, 'redirectEditLegacy'])->name('legacy.usuarios.edit');
    Route::get('/Solicitudes', [SolicitarCursoController::class, 'redirectAdminLegacy'])->name('legacy.solicitudes.index');

    Route::put('/usuario/{id}/Activar', [UsuarioController::class, 'activar'])->name('legacy.usuarios.activar');
    Route::put('/usuario/{id}/desactivar', [UsuarioController::class, 'desactivar'])->name('legacy.usuarios.desactivar');
    Route::put('/solicitud/negar/{id}', [SolicitarCursoController::class, 'negar'])->name('legacy.solicitudes.negar');

    Route::get('/EditarCurso/{id}', [CursoController::class, 'redirectEditLegacy'])->name('legacy.cursos.edit');
    Route::get('/RegistrarCurso/{id}', [CursoController::class, 'redirectCreateLegacy'])->name('legacy.cursos.create');
    Route::post('/Cursos', [CursoController::class, 'store'])->name('legacy.cursos.store');
    Route::put('/Curso/{id}', [CursoController::class, 'updateLegacy'])->name('legacy.cursos.update');
    Route::put('/CursoTerminar/{id}', [CursoController::class, 'terminarCursoLegacy'])->name('legacy.cursos.terminar');
    Route::put('/CursoIniciar/{id}', [CursoController::class, 'iniciarCursoLegacy'])->name('legacy.cursos.iniciar');
    Route::delete('/Curso/{id}', [CursoController::class, 'destroyLegacy'])->name('legacy.cursos.destroy');
});

// Compatibilidad de URIs del módulo de capacitación externa: nomenclatura anterior.
Route::middleware('auth')->group(function () {
    Route::get('/capacitacionesext/crear', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'redirectCreateLegacy'])->name('legacy.capacitacionesext.create');
    Route::post('/capacitacionesext', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'store'])->name('legacy.capacitacionesext.store');
    Route::delete('/capacitacionesext/{registro}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'destroy'])->name('legacy.capacitacionesext.destroy');

    Route::middleware(['role:admin,CAD,Jefe departamento,Subdirector Academico'])->group(function () {
        Route::get('/capacitacionesext', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'redirectIndexLegacy'])->name('legacy.capacitacionesext.index');
        Route::get('/capacitacionesext/filtrar', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'redirectFiltrarLegacy'])->name('legacy.capacitacionesext.filtrar');
    });

    Route::middleware(['role:admin,CAD'])->group(function () {
        Route::put('/capacitacionesext/actualizar-status/{registro}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'actualizarStatus'])->name('legacy.capacitacionesext.actualizarStatus');
        Route::put('/capacitacionesext/actualizar-folio/{registro}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'actualizarFolio'])->name('legacy.capacitacionesext.actualizarFolio');
        Route::post('/capacitacionesext/actualizar-datos/{registro}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'actualizarDatos'])->name('legacy.capacitacionesext.actualizarDatos');
        Route::get('/capacitacionesext/constancia/{registro}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'redirectConstanciaLegacy'])->name('legacy.capacitacionesext.constancia');
    });
});

// =====================================================
// RUTAS PÚBLICAS PARA VERIFICACIÓN DE DOCUMENTOS QR
// =====================================================

// Rutas públicas (sin middleware auth) para verificación de documentos
Route::get('/verificar-constancia/{numero}', [VerificacionPublicaController::class, 'verificarConstancia'])->name('verificacion.constancia')->where('numero', '.*');
Route::get('/verificar-reconocimiento/{numero}', [VerificacionPublicaController::class, 'verificarReconocimiento'])->name('verificacion.reconocimiento')->where('numero', '.*');
Route::get('/verificar-diploma/{numero}', [VerificacionPublicaController::class, 'verificarDiploma'])->name('verificacion.diploma')->where('numero', '.*');

// Ruta general de verificación (detecta automáticamente el tipo)
Route::get('/verificar/{numero}', [VerificacionPublicaController::class, 'verificarDocumento'])->name('verificacion.general')->where('numero', '.*');



require __DIR__.'/auth.php';
