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
use App\Http\Controllers\ConstanciaCursoController;
use App\Http\Controllers\ConstanciaDiplomadoController;
use App\Http\Controllers\VerificacionPublicaController;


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
});

Route::middleware(['auth', 'role:Jefe departamento'])->group(function (){

    // DNC: las rutas estáticas deben resolverse antes de /solicitudes/{solicitud}
    Route::get('/solicitudes/create', [SolicitarCursoController::class, 'create'])->name('solicitudes.create');
    Route::post('/solicitudes', [SolicitarCursoController::class, 'store'])->name('solicitudes.store');
    Route::get('/solicitudes/propias', [SolicitarCursoController::class, 'jefe_departamento_index'])->name('solicitudes.propias.index');
    Route::delete('/solicitudes/{solicitud}', [SolicitarCursoController::class, 'destroy'])->name('solicitudes.destroy');
});

Route::middleware(['auth', 'role:Jefe departamento,admin,CAD'])->group(function (){
    // DNC
    Route::get('/solicitudes/{solicitud}', [SolicitarCursoController::class, 'show'])->name('solicitudes.show');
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
});

// =====================================================
// RUTAS DEL MÓDULO DE DIPLOMADOS
// =====================================================

// Asignación de números de registro: solo coordinación de diplomados
Route::middleware(['auth', 'role:admin,CAD'])->group(function () {
    Route::post('/diplomados/registros', [DiplomadosController::class, 'guardarRegistro'])
        ->name('diplomados.registros.store');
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
