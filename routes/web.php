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
    Route::get('/encuesta/{curso_id}', [EncuestaController::class, 'formulario'])->name('encuestas.formulario');
    Route::post('/encuesta', [EncuestaController::class, 'store'])->name('encuestas.store');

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

    Route::get('/admin/entregar-calificacion/{id}', [CursoController::class, 'entregar_calificaciones'])->name('cursos.calificaciones.entregar');
    Route::get('/admin/devolver-calificacion/{id}', [CursoController::class, 'devolver_calificaciones'])->name('cursos.calificaciones.devolver');

    Route::get('/curso/{curso_id}/pdf', [CursoController::class, 'generarPDF'])->name('cursos.pdf');
    Route::get('/cursos/estadisticas', [CursoController::class, 'estadisticas_index'])->name('cursos.estadisticas.index');
    Route::get('/cursos/estadisticas/{anio}', [CursoController::class, 'estadisticas_show'])->name('cursos.estadisticas.show');

    // Constancias de Cursos
    Route::get('/curso/{curso_id}/constancia/{participante_id}', [ConstanciaCursoController::class, 'generarPDF'])->name('cursos.constancias.show');
    Route::get('/curso/{curso_id}/reconocimiento-instructor/{instructor_id}', [ConstanciaCursoController::class, 'generarReconocimientoInstructor'])->name('cursos.reconocimientos.instructor');


    //Encuesta
    Route::get('/encuestas/resultados/{curso_id}', [EncuestaController::class, 'resultados'])->name('encuestas.resultados');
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
    Route::get('/instructor/curso/{id}', [InstructorController::class, 'show'])->name('instructor.cursos.show');
    Route::get('/instructor/calificar/{id}', [InstructorController::class, 'edit'])->name('instructor.calificaciones.edit');
    Route::put('/instructor/calificar/{cursos_participante}', [InstructorController::class, 'update'])->name('instructor.calificaciones.update');
    Route::get('/instructor/subir-calificacion/{id}', [InstructorController::class, 'subir_calificaciones'])->name('instructor.calificaciones.subir');
    Route::post('/curso/{curso_id}/subir-ficha-tecnica', [InstructorController::class, 'subir_fichatecnica'])->name('cursos.ficha_tecnica.store');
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
        Route::get('/formulario', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'create'])->name('registros.create');
        Route::post('/store', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'store'])->name('registros.store');
        Route::get('/mis-capacitaciones', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'mis_capacitaciones'])->name('registros.propios.index');
        Route::delete('/eliminar/{id}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'destroy'])->name('registros.destroy');

        // Revisión global (coordinación y dirección)
        Route::middleware(['role:admin,CAD,Jefe departamento,Subdirector Academico'])->group(function () {
            Route::get('/datos', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'index'])->name('registros.index');
            Route::get('/filtrar', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'filtrar'])->name('registros.filtrar');
        });

        // Validación y constancias (coordinación de capacitación)
        Route::middleware(['role:admin,CAD'])->group(function () {
            Route::put('/actualizar-status/{id}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'actualizarStatus'])->name('registros.actualizar_status');
            Route::put('/actualizar-folio/{id}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'actualizarFolio'])->name('registros.actualizar_folio');
            Route::post('/actualizar-datos/{id}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'actualizarDatos'])->name('registros.actualizar_datos');
            Route::get('/constancia/{id}', [App\Http\Controllers\ConstanciaController::class, 'generarPDF'])->name('constancias.show');
        });
    });
});

// =====================================================
// RUTAS DEL MÓDULO DE DIPLOMADOS
// =====================================================

// Asignación de números de registro: solo coordinación de diplomados
Route::middleware(['auth', 'role:admin,CAD'])->group(function () {
    Route::post('/diplomados/guardar-registro', [DiplomadosController::class, 'guardarRegistro'])
        ->name('diplomados.registros.store');
});

Route::middleware('auth')->group(function () {
    // Rutas principales del módulo de diplomados
    Route::prefix('diplomados')->name('diplomados.')->group(function () {
        // Vista principal del módulo de diplomados
        Route::get('/', [DiplomadosController::class, 'dashboard'])->name('index');

        // Ofertas de diplomados (visible para todos)
        Route::get('/oferta', [DiplomadosController::class, 'mostrarOferta'])->name('ofertas.index');

        // Solicitudes generales
        Route::get('/solicitudes', [SolicitudesController::class, 'solicitudes'])->name('solicitudes');

        // Solicitudes para participantes (docentes)
        Route::post('/solicitar-docente/{diplomado}', [SolicitudesController::class, 'solicitar_Docente_Oferta'])->name('solicitar_docente_oferta.store');

        // Solicitudes para instructores
        Route::post('/solicitar-instructor/{diplomado}', [SolicitudesController::class, 'solicitar_instructor_Oferta'])->name('solicitar_instructor_oferta.store');

        // Diplomados en curso y terminados para participantes (docentes)
        Route::get('/en-curso/docente', [DiplomadosController::class, 'curso_docente'])->name('docente.cursos.index');
        Route::get('/terminados/docente', [DiplomadosController::class, 'terminado_docente'])->name('docente.cursos.terminados');
        Route::get('/detalle/participante/{id}', [DiplomadosController::class, 'detalles_participante'])->name('docente.cursos.show');

        // Detalle general de diplomados (disponible para todos)
        Route::get('/detalle/{id}', [DiplomadosController::class, 'detalles'])->name('cursos.show');

        // Rutas para instructores
        Route::middleware(['role:Instructor'])->group(function () {
            Route::get('/en-curso/instructor', [DiplomadosController::class, 'curso_instructor'])->name('instructor.cursos.index');
            Route::get('/terminados/instructor', [DiplomadosController::class, 'terminado_instructor'])->name('instructor.cursos.terminados');
            Route::get('/detalle/instructor/{id}', [DiplomadosController::class, 'detalles_instructor'])->name('instructor.cursos.show');
            Route::get('/modulo/detalle/{modulo}', [ModuloController::class, 'detalles_modulo'])->name('modulos.show');
            Route::post('/calificar/participante', [ModuloController::class, 'actualizar_calificacion_participante'])->name('calificaciones.update');
        });

        // Rutas administrativas (admin, CAD, Jefe departamento, Subdirector)
        Route::middleware(['role:admin,CAD,Jefe departamento,Subdirector Academico'])->group(function () {
            // Gestión de diplomados
            Route::get('/diplomados', [DiplomadosController::class, 'index'])->name('gestion.index');
            Route::get('/diplomados/crear', [DiplomadosController::class, 'create'])->name('gestion.create');
            Route::post('/diplomados', [DiplomadosController::class, 'store'])->name('gestion.store');
            Route::get('/diplomados/{id}/editar', [DiplomadosController::class, 'edit'])->name('gestion.edit');
            Route::put('/diplomados/{id}', [DiplomadosController::class, 'update'])->name('gestion.update');
            Route::delete('/diplomados/{id}', [DiplomadosController::class, 'destroy'])->name('gestion.destroy');
            Route::get('/diplomados/archivados', [DiplomadosController::class, 'archivados'])->name('gestion.archivados');
            Route::put('/diplomados/{id}/restaurar', [DiplomadosController::class, 'restaurar'])->name('gestion.restaurar');
            Route::delete('/diplomados/{id}/purgar', [DiplomadosController::class, 'purgar'])->name('gestion.purgar');

            // Gestión de módulos
            Route::get('/modulos/crear/{id}', [ModuloController::class, 'create'])->name('modulos.create');
            Route::post('/modulos', [ModuloController::class, 'store'])->name('modulos.store');
            Route::get('/modulos/{id}/editar', [ModuloController::class, 'edit'])->name('modulos.edit');
            Route::put('/modulos/{id}', [ModuloController::class, 'update'])->name('modulos.update');

            // Gestión de solicitudes
            Route::get('/solicitudes/{id}', [SolicitudesController::class, 'index'])->name('solicitudes.diplomado.index');
            Route::put('/solicitud-docente/aceptar/{id}', [SolicitudesController::class, 'aceptar_docente'])->name('solicitudes.docente.aceptar');
            Route::put('/solicitud-docente/negar/{id}', [SolicitudesController::class, 'negar_docente'])->name('solicitudes.docente.negar');
            Route::put('/solicitud-instructor/aceptar/{id}', [SolicitudesController::class, 'aceptar_instructor'])->name('solicitudes.instructor.aceptar');
            Route::put('/solicitud-instructor/negar/{id}', [SolicitudesController::class, 'negar_instructor'])->name('solicitudes.instructor.negar');
        });

        // Rutas exclusivas para admin y CAD
        Route::middleware(['role:admin,CAD'])->group(function () {
            // Docentes inscritos por diplomado
            Route::get('/docentes-inscritos/{id}', [DiplomadosController::class, 'docentesInscritos'])->name('cursos.docentes.index');

            // Constancias de diplomados
            Route::get('/constancia/{diplomado_id}/{participante_id}/{tipo}', [ConstanciaDiplomadoController::class, 'generarPDF'])->name('constancias.show');
        });
    });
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

// Rutas para usar los nombres originales manteniendo compatibilidad
Route::middleware('auth')->group(function () {
    Route::get('/capacitacionesext/crear', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'create'])->name('capacitacionesext.create');
    Route::post('/capacitacionesext', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'store'])->name('capacitacionesext.store');
    Route::delete('/capacitacionesext/{id}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'destroy'])->name('capacitacionesext.destroy');

    Route::middleware(['role:admin,CAD,Jefe departamento,Subdirector Academico'])->group(function () {
        Route::get('/capacitacionesext', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'index'])->name('capacitacionesext.index');
        Route::get('/capacitacionesext/filtrar', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'filtrar'])->name('capacitacionesext.filtrar');
    });

    Route::middleware(['role:admin,CAD'])->group(function () {
        Route::put('/capacitacionesext/actualizar-status/{id}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'actualizarStatus'])->name('capacitacionesext.actualizarStatus');
        Route::put('/capacitacionesext/actualizar-folio/{id}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'actualizarFolio'])->name('capacitacionesext.actualizarFolio');
        Route::post('/capacitacionesext/actualizar-datos/{id}', [App\Http\Controllers\RegistroCapacitacionesExtController::class, 'actualizarDatos'])->name('capacitacionesext.actualizarDatos');
        Route::get('/capacitacionesext/constancia/{id}', [App\Http\Controllers\ConstanciaController::class, 'generarPDF'])->name('capacitacionesext.constancia');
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
