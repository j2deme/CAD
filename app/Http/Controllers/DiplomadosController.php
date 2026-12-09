<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Diplomado;
use App\Models\Modulo;
use App\Models\Participante;
use App\Models\DiplomadoParticipante;
use App\Models\DiplomadoInstructor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DiplomadosController extends Controller
{
    /**
     * Relaciones que impiden el borrado físico: si existen, el diplomado se
     * archiva para conservar solicitudes, módulos, calificaciones y folios.
     */
    private const RELACIONES_DEPENDIENTES = [
        'solicitudesParticipantes',
        'solicitudesInstructores',
        'modulos',
        'calificacionesModulos',
    ];
    /**
     * Vista principal del módulo de diplomados.
     */
    public function dashboard()
    {
        return view('diplomados.dashboard', [
            'user' => Auth::user(),
        ]);
    }

    private function redirectLegacy(Request $request, string $destino, array $parametros = []): \Illuminate\Http\RedirectResponse
    {
        $url = route($destino, $parametros);

        if ($request->getQueryString()) {
            $url .= '?'.$request->getQueryString();
        }

        return redirect()->to($url, 301);
    }

    public function redirectOfertaLegacy(Request $request)
    {
        return $this->redirectLegacy($request, 'diplomados.ofertas.index');
    }

    public function redirectGestionLegacy(Request $request)
    {
        return $this->redirectLegacy($request, 'diplomados.gestion.index');
    }

    public function redirectGestionCreateLegacy(Request $request)
    {
        return $this->redirectLegacy($request, 'diplomados.gestion.create');
    }

    public function redirectGestionEditLegacy(Request $request, $diplomado)
    {
        return $this->redirectLegacy($request, 'diplomados.gestion.edit', ['diplomado' => $diplomado]);
    }

    public function redirectArchivadosLegacy(Request $request)
    {
        return $this->redirectLegacy($request, 'diplomados.gestion.archivados');
    }

    public function redirectCursoDocenteLegacy(Request $request)
    {
        return $this->redirectLegacy($request, 'diplomados.docente.cursos.index');
    }

    public function redirectTerminadoDocenteLegacy(Request $request)
    {
        return $this->redirectLegacy($request, 'diplomados.docente.cursos.terminados');
    }

    public function redirectDetalleParticipanteLegacy(Request $request, $diplomado)
    {
        return $this->redirectLegacy($request, 'diplomados.docente.cursos.show', ['diplomado' => $diplomado]);
    }

    public function redirectDetalleLegacy(Request $request, $diplomado)
    {
        return $this->redirectLegacy($request, 'diplomados.cursos.show', ['diplomado' => $diplomado]);
    }

    public function redirectCursoInstructorLegacy(Request $request)
    {
        return $this->redirectLegacy($request, 'diplomados.instructor.cursos.index');
    }

    public function redirectTerminadoInstructorLegacy(Request $request)
    {
        return $this->redirectLegacy($request, 'diplomados.instructor.cursos.terminados');
    }

    public function redirectDetalleInstructorLegacy(Request $request, $diplomado)
    {
        return $this->redirectLegacy($request, 'diplomados.instructor.cursos.show', ['diplomado' => $diplomado]);
    }

    public function redirectModuloLegacy(Request $request, $modulo)
    {
        return $this->redirectLegacy($request, 'diplomados.modulos.show', ['modulo' => $modulo]);
    }

    public function redirectModuloCreateLegacy(Request $request, $diplomado)
    {
        return $this->redirectLegacy($request, 'diplomados.modulos.create', ['diplomado' => $diplomado]);
    }

    public function redirectModuloEditLegacy(Request $request, $modulo)
    {
        return $this->redirectLegacy($request, 'diplomados.modulos.edit', ['modulo' => $modulo]);
    }

    public function redirectDocentesLegacy(Request $request, $diplomado)
    {
        return $this->redirectLegacy($request, 'diplomados.cursos.docentes.index', ['diplomado' => $diplomado]);
    }

    public function redirectConstanciaLegacy(Request $request, $diplomado, $participante, $tipo)
    {
        return $this->redirectLegacy($request, 'diplomados.constancias.show', [
            'diplomado' => $diplomado,
            'participante' => $participante,
            'tipo' => $tipo,
        ]);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
{
    $user = Auth::user();

    // Nombres de rol canónicos para la vista
    $user_roles = $user->roles->pluck('nombre')->toArray();


    //  Filtros de búsqueda
    $query = Diplomado::query();

    if ($request->filled('nombre')) {
        $query->where('nombre', 'like', '%' . $request->nombre . '%');
    }

    if ($request->filled('tipo')) {
        $query->where('tipo', $request->tipo);
    }

    if ($request->filled('sede')) {
        $query->where('sede', 'like', '%' . $request->sede . '%');
    }

    if ($request->filled('inicio_oferta')) {
        $query->whereDate('inicio_oferta', '>=', $request->inicio_oferta);
    }

    if ($request->filled('termino_realizacion')) {
        $query->whereDate('termino_realizacion', '<=', $request->termino_realizacion);
    }

    $diplomados = $query->orderBy('inicio_oferta', 'desc')->get();

    return view('diplomados.admin.diplomadosregistrados', compact('diplomados', 'user_roles'));
}

    public function detalles($diplomado)
    {
        $diplomado = Diplomado::withTrashed()->findOrFail($diplomado);
        $modulos = Modulo::where('diplomado_id', $diplomado->id)->with('instructor', 'calificacionesModulos')->orderBy('numero')->get();

        return view('diplomados.detallediplomado', compact('diplomado', 'modulos'));
    }

    public function detalles_participante($diplomado)
    {
        $diplomado = Diplomado::withTrashed()->findOrFail($diplomado);
        $user = Auth::user();
        $modulos = Modulo::where('diplomado_id', $diplomado->id)->with('instructor')->orderBy('numero')->get();

        return view('diplomados.participante.detallediplomado', compact('diplomado', 'modulos', 'user'));
    }

    public function detalles_instructor($diplomado)
    {
        $diplomado = Diplomado::withTrashed()->findOrFail($diplomado);

        // Obtener los módulos junto con el instructor y las calificaciones
        $modulos = Modulo::where('diplomado_id', $diplomado->id)
            ->with(['instructor.user.datoGeneral', 'calificacionesModulos'])
            ->orderBy('numero')
            ->get();

        return view('diplomados.instructor.detallediplomado', compact('diplomado', 'modulos'));
    }
    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('diplomados.admin.registrodiplomado');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'nombre' => 'required|string|max:255',
            'objetivo' => 'required|string|max:255',
            'tipo' => 'required|string',
            'clase' => 'required|string',
            'sede' => 'required|string|max:255',
            'responsable' => 'required|string|max:255',
            'correo_contacto' => 'required|email',
            'inicio_oferta' => 'required|date',
            'termino_oferta' => 'required|date',
            'inicio_realizacion' => 'required|date',
            'termino_realizacion' => 'required|date',
        ]);

        Diplomado::create($validatedData);

        return redirect()->route('diplomados.gestion.index')->with('success', 'Diplomado registrado con éxito');
    }

    public function edit($diplomado)
    {
        $diplomado = Diplomado::findOrFail($diplomado);
        return view('diplomados.admin.registrodiplomado', compact('diplomado'));
    }

    public function update(Request $request, $diplomado)
    {
        $diplomado = Diplomado::findOrFail($diplomado);

        $validatedData = $request->validate([
            'nombre' => 'required|string|max:255',
            'objetivo' => 'required|string|max:255',
            'tipo' => 'required|string',
            'clase' => 'required|string',
            'sede' => 'required|string|max:255',
            'responsable' => 'required|string|max:255',
            'correo_contacto' => 'required|email',
            'inicio_oferta' => 'required|date',
            'termino_oferta' => 'required|date',
            'inicio_realizacion' => 'required|date',
            'termino_realizacion' => 'required|date',
        ]);

        $diplomado->update($validatedData);

        return redirect()->route('diplomados.gestion.index')->with('success', 'Diplomado actualizado exitosamente');
    }

    public function mostrarOferta()
    {
        // Filtra los diplomados que están dentro del rango de fecha de oferta
        $diplomados = Diplomado::whereDate('inicio_oferta', '<=', now())
            ->whereDate('termino_oferta', '>=', now())
            ->get();

        $user = Auth::user();

        // Verifica si el usuario tiene una relación de instructor
        $diplomadosConSolicitudInstructor = [];
        if ($user->instructor) {
            $diplomadosConSolicitudInstructor = $user->instructor->solicitudes()->pluck('diplomado_id')->toArray();
        }

        // Verifica si el usuario tiene una relación de participante
        $diplomadosConSolicitudParticipante = [];
        if ($user->participante) {
            $diplomadosConSolicitudParticipante = $user->participante->solicitudes()->pluck('diplomado_id')->toArray();
        }

        // Pasa las variables a la vista
        return view('diplomados.oferta', compact(
            'diplomados',
            'user',
            'diplomadosConSolicitudInstructor',
            'diplomadosConSolicitudParticipante'
        ));
    }


    public function curso_docente(Request $request)
{
    $user = Auth::user();
    $hoy = Carbon::today();

    if (!$user->participante) {
        return redirect()->route('diplomados.index')
            ->with('error', 'No tienes perfil de participante para consultar diplomados.');
    }

    $query = DiplomadoParticipante::where('participante_id', $user->participante->id)
        ->where('estatus', 2)
        ->whereHas('diplomado', function ($q) use ($hoy) {
            $q->where('inicio_realizacion', '<=', $hoy)
              ->where('termino_realizacion', '>=', $hoy);
        })
        ->with('diplomado');

    // FILTRO: Nombre
    if ($request->filled('nombre')) {
        $query->whereHas('diplomado', function ($q) use ($request) {
            $q->where('nombre', 'LIKE', '%' . $request->nombre . '%');
        });
    }

    // FILTRO: Fecha inicio
    if ($request->filled('fecha_inicio')) {
        $query->whereHas('diplomado', function ($q) use ($request) {
            $q->whereDate('inicio_realizacion', '>=', $request->fecha_inicio);
        });
    }

    // FILTRO: Fecha fin
    if ($request->filled('fecha_fin')) {
        $query->whereHas('diplomado', function ($q) use ($request) {
            $q->whereDate('termino_realizacion', '<=', $request->fecha_fin);
        });
    }

    $diplomados = $query->get();

    return view('diplomados.participante.en_curso', compact('diplomados'));
}


    public function terminado_docente()
    {
        $user = Auth::user();
        $hoy = Carbon::today();

        if (!$user->participante) {
            return redirect()->route('diplomados.index')
                ->with('error', 'No tienes perfil de participante para consultar diplomados.');
        }

        // Obtener los diplomados terminados asociados al participante autenticado
        $diplomados = DiplomadoParticipante::where('participante_id', $user->participante->id)
            ->where('estatus', 2)
            ->whereHas('diplomado', function ($query) use ($hoy) {
                $query->withTrashed()->where('termino_realizacion', '<', $hoy);
            })
            ->with(['diplomado' => function ($query) {
                $query->withTrashed();
            }])
            ->get();

        return view('diplomados.participante.terminado', compact('diplomados'));
    }

    public function curso_instructor(Request $request)
{
    $user = Auth::user();
    $hoy = Carbon::today();

    if (!$user->instructor) {
        return redirect()->route('diplomados.index')
            ->with('error', 'No tienes perfil de instructor para consultar diplomados.');
    }

    // Diplomados asociados al instructor actual que están en curso
    $query = DiplomadoInstructor::where('instructor_id', $user->instructor->id)
        ->where('estatus', 2)
        ->whereHas('diplomado', function ($q) use ($hoy) {
            $q->where('inicio_realizacion', '<=', $hoy)
              ->where('termino_realizacion', '>=', $hoy);
        })
        ->with('diplomado');

    // FILTRO: Nombre del diplomado
    if ($request->filled('nombre')) {
        $query->whereHas('diplomado', function ($q) use ($request) {
            $q->where('nombre', 'LIKE', '%' . $request->nombre . '%');
        });
    }

    // FILTRO: Fecha inicio
    if ($request->filled('fecha_inicio')) {
        $query->whereHas('diplomado', function ($q) use ($request) {
            $q->whereDate('inicio_realizacion', '>=', $request->fecha_inicio);
        });
    }

    // FILTRO: Fecha fin
    if ($request->filled('fecha_fin')) {
        $query->whereHas('diplomado', function ($q) use ($request) {
            $q->whereDate('termino_realizacion', '<=', $request->fecha_fin);
        });
    }

    $diplomados = $query->get();

    return view('diplomados.instructor.en_curso', compact('diplomados'));
}



    public function terminado_instructor()
    {
        $user = Auth::user();
        $hoy = Carbon::today();

        if (!$user->instructor) {
            return redirect()->route('diplomados.index')
                ->with('error', 'No tienes perfil de instructor para consultar diplomados.');
        }

        // Obtener los diplomados terminados asociados al instructor autenticado
        $diplomados = DiplomadoInstructor::where('instructor_id', $user->instructor->id)
            ->where('estatus', 2)
            ->whereHas('diplomado', function ($query) use ($hoy) {
                $query->withTrashed()->where('termino_realizacion', '<', $hoy);
            })
            ->with(['diplomado' => function ($query) {
                $query->withTrashed();
            }])
            ->get();

        return view('diplomados.instructor.terminado', compact('diplomados'));
    }


    public function destroy($diplomado)
    {
        $diplomado = Diplomado::withCount(self::RELACIONES_DEPENDIENTES)->findOrFail($diplomado);

        if ($this->tieneDependencias($diplomado)) {
            $diplomado->delete();

            return redirect()->route('diplomados.gestion.index')
                ->with('success', 'Diplomado archivado. Su historial y sus folios se conservan.');
        }

        $diplomado->forceDelete();

        return redirect()->route('diplomados.gestion.index')
            ->with('success', 'Diplomado eliminado correctamente.');
    }

    /**
     * Diplomados archivados, disponibles para restaurar o purgar.
     */
    public function archivados()
    {
        $diplomados = Diplomado::onlyTrashed()
            ->withCount(self::RELACIONES_DEPENDIENTES)
            ->orderByDesc('deleted_at')
            ->get();

        $user_roles = Auth::user()->roles->pluck('nombre')->toArray();

        return view('diplomados.admin.diplomadosarchivados', compact('diplomados', 'user_roles'));
    }

    public function restaurar($diplomado)
    {
        $diplomado = Diplomado::onlyTrashed()->findOrFail($diplomado);
        $diplomado->restore();

        return redirect()->route('diplomados.gestion.archivados')
            ->with('success', 'Diplomado restaurado correctamente.');
    }

    public function purgar($diplomado)
    {
        $diplomado = Diplomado::onlyTrashed()
            ->withCount(self::RELACIONES_DEPENDIENTES)
            ->findOrFail($diplomado);

        if ($this->tieneDependencias($diplomado)) {
            return redirect()->route('diplomados.gestion.archivados')
                ->with('error', 'No se puede eliminar definitivamente un diplomado con historial. Restáuralo o conserva el archivo.');
        }

        $diplomado->forceDelete();

        return redirect()->route('diplomados.gestion.archivados')
            ->with('success', 'Diplomado eliminado definitivamente.');
    }

    private function tieneDependencias(Diplomado $diplomado): bool
    {
        return $diplomado->solicitudes_participantes_count > 0
            || $diplomado->solicitudes_instructores_count > 0
            || $diplomado->modulos_count > 0
            || $diplomado->calificaciones_modulos_count > 0;
    }

    /**
     * Mostrar los docentes inscritos de un diplomado específico
     */
    public function docentesInscritos($diplomado)
{
    // Obtener el diplomado específico con sus solicitudes aceptadas
    $diplomado = Diplomado::withTrashed()->with([
        'solicitudesParticipantes' => function ($query) {
            $query->where('estatus', 2)
                  ->with([
                      'participante.user.datoGeneral',
                      'participante.user' => function ($q) {
                          $q->select('id', 'email');
                      }
                  ]);
        },
        'solicitudesInstructores' => function ($query) {
            $query->where('estatus', 2)
                  ->with([
                      'instructor.user.datoGeneral',
                      'instructor.user' => function ($q) {
                          $q->select('id', 'email');
                      }
                  ]);
        }
    ])->findOrFail($diplomado);

    return view('diplomados.admin.docentes-inscritos', compact('diplomado'));
}


  public function guardarRegistro(Request $request)
{
    $request->validate([
        'id' => 'required',
        'tipo' => 'required|in:participante,instructor',
        'numero' => 'required|string'
    ]);

    $id = $request->id;
    $tipo = $request->tipo; // participante o instructor
    $numero = strtoupper($request->numero); // Convertimos a mayúsculas por consistencia

    // Regex según el tipo
    $regexInstructor = '/^[A-Z0-9]{2}-\d{4}\/I-[A-Z0-9]{2}$/';
    $regexParticipante = '/^[A-Z0-9]{2}-\d{4}\/[A-Z0-9]{3}$/';

    // Validación por tipo
    if ($tipo === "instructor" && !preg_match($regexInstructor, $numero)) {
        return response()->json([
            "success" => false,
            "message" => "El número de registro para INSTRUCTOR debe tener el formato: XX-YYYY/I-XX"
        ]);
    }

    if ($tipo === "participante" && !preg_match($regexParticipante, $numero)) {
        return response()->json([
            "success" => false,
            "message" => "El número de registro para PARTICIPANTE debe tener el formato: XX-YYYY/XX"
        ]);
    }

    // Agregar el prefijo TNM-169-
    $numeroCompleto = 'TNM-169-' . $numero;

    // Validar que NO exista en ninguna de las dos tablas
    $existeParticipante = DiplomadoParticipante::where('numero_registro', $numeroCompleto)->exists();
    $existeInstructor   = DiplomadoInstructor::where('numero_registro', $numeroCompleto)->exists();

    if ($existeParticipante || $existeInstructor) {
        return response()->json([
            "success" => false,
            "message" => "El número de registro '{$numeroCompleto}' ya está asignado. Debes usar uno diferente."
        ]);
    }

    // Buscar solicitud según tipo
    if ($tipo === "participante") {
        $solicitud = DiplomadoParticipante::find($id);
    } else {
        $solicitud = DiplomadoInstructor::find($id);
    }

    if (!$solicitud) {
        return response()->json([
            "success" => false,
            "message" => "No se encontró la solicitud."
        ]);
    }

    // Solo se asigna número de registro a solicitudes aprobadas
    if ((int) $solicitud->estatus !== 2) {
        return response()->json([
            "success" => false,
            "message" => "Solo se puede asignar número de registro a solicitudes aprobadas."
        ], 422);
    }

    // Guardar en BD
    $solicitud->numero_registro = $numeroCompleto;
    $solicitud->save();

    return response()->json(["success" => true]);
}

}
