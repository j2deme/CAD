<?php

namespace App\Http\Controllers;

use App\Models\Curso;
use App\Models\Periodo;
use App\Models\CursoParticipante;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class InstructorController extends Controller
{
    /**
     * Display a listing of the resource.
     */



public function index(Request $request)
{
    // Obtener el instructor asociado al usuario autenticado
    $instructor = $request->user()->instructor;

    if (!$instructor) {
        return redirect()->route('inicio')
            ->with('error', 'No tienes perfil de instructor para consultar cursos.');
    }

    $instructorId = $instructor->id;

    // Iniciar la consulta de cursos donde el instructor está asignado
    $query = Curso::whereHas('instructores', function ($q) use ($instructorId) {
        $q->where('instructor_id', $instructorId);
    })->with('periodo');

    // Filtro de búsqueda (por nombre, modalidad, lugar, etc.)
    if ($request->filled('q')) {
        $q = $request->input('q');
        $query->where(function ($sub) use ($q) {
            $sub->where('nombre', 'like', "%$q%")
                ->orWhere('modalidad', 'like', "%$q%")
                ->orWhere('lugar', 'like', "%$q%");
        });
    }

    // Filtro por periodo 
    if ($request->filled('periodo_id')) {
        $query->where('periodo_id', $request->periodo_id);
    }

    // Paginar y mantener query string para que links conserven filtros
    $cursos = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

    // Cargar todos los periodos para el select
    $periodos = Periodo::orderBy('periodo', 'desc')->get();

    // Valor seleccionado (opcional, para mantener selección en el select)
    $periodoFiltro = $request->input('periodo_id');

    // Pasar variables a la vista
    return view('vistas.cursos.instructor.index', compact('cursos', 'periodos', 'periodoFiltro'));
}

    /**
     * Compatibilidad de URIs: /instructor/curso/{curso} → /instructor/cursos/{curso}.
     */
    public function redirectShowLegacy(Request $request, $curso)
    {
        return $this->redirectLegacy($request, 'instructor.cursos.show', ['curso' => $curso]);
    }

    /**
     * Compatibilidad de URIs: /instructor/calificar/{inscripcion} → /instructor/calificaciones/{inscripcion}/edit.
     */
    public function redirectEditLegacy(Request $request, $inscripcion)
    {
        return $this->redirectLegacy($request, 'instructor.calificaciones.edit', ['inscripcion' => $inscripcion]);
    }

    /**
     * Compatibilidad de URIs: /instructor/subir-calificacion/{curso} → /instructor/cursos/{curso}/calificaciones/subir.
     */
    public function redirectSubirLegacy(Request $request, $curso)
    {
        return $this->redirectLegacy($request, 'instructor.calificaciones.subir', ['curso' => $curso]);
    }

    private function redirectLegacy(Request $request, string $destino, array $parametros = [])
    {
        $url = route($destino, $parametros);

        if ($request->getQueryString()) {
            $url .= '?'.$request->getQueryString();
        }

        return redirect()->to($url, 301);
    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Agregar validaciones si es necesario
    }

    /**
     * Display the specified resource.
     */
    public function show($curso)
    {
        $curso = Curso::findOrFail($curso);
        $ParticipantesInscritos = CursoParticipante::where('curso_id', $curso->id)->with(['participante'])->get();
        $ParticipantesOrdenados = $ParticipantesInscritos->sortBy(function ($cursoParticipante) {
            return $cursoParticipante->participante?->user?->datoGeneral?->apellido_paterno ?? '';
        });
        return view('vistas.cursos.instructor.show', compact('curso', 'ParticipantesOrdenados'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($inscripcion)
    {
        // Obtener el registro de CursoParticipante con relación a curso y participante
        $curso_participante = CursoParticipante::with('curso', 'participante')->findOrFail($inscripcion);

        // Retornar vista para calificar al participante
        return view('vistas.cursos.instructor.edit', compact('curso_participante'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, CursoParticipante $inscripcion)
    {
        // Validación de entrada
        $request->validate([
            'calificacion' => 'required|numeric|min:0|max:100',
            'comentarios' => 'nullable|string|max:1000', // Agregar restricción de longitud si es necesario
        ]);

        // Determinar si está acreditado
        $acreditado = $request->calificacion >= 70 ? 2 : 1;

        // Actualizar la información en el modelo
        $inscripcion->update([
            'calificacion' => $request->calificacion,
            'comentarios' => $request->comentarios,
            'acreditado' => $acreditado
        ]);

        return redirect()->route('instructor.cursos.show', $inscripcion->curso_id)->with('status', 'Calificación actualizada correctamente');
    }

    /**
     * Subir calificaciones para un curso.
     */
    public function subir_calificaciones($curso)
    {
        $curso = Curso::find($curso);

        // Validación de existencia de curso
        if (!$curso) {
            return back()->withErrors(['error' => 'El curso no existe.']);
        }

        $curso->estado_calificacion = 1;
        $curso->save();

        return redirect()->route('instructor.cursos.show', $curso->id)->with('success', 'Calificaciónes subidas correctamente.');
    }

    /**
     * Subir ficha técnica de un curso.
     */
    public function subir_fichatecnica(Request $request, $curso)
    {
        // Validar el archivo
        $request->validate([
            'ficha_tecnica' => 'required|file|mimes:pdf|max:2048', // Máximo 2MB y debe ser PDF
        ]);

        // Obtener el curso por ID
        $curso = Curso::find($curso);

        // Validación si el curso no existe
        if (!$curso) {
            return back()->withErrors(['error' => 'El curso no existe.']);
        }

        // Manejar el archivo de la ficha técnica
        if ($request->hasFile('ficha_tecnica') && $request->file('ficha_tecnica')->isValid()) {
            // Eliminar la ficha técnica anterior si existe
            if ($curso->ficha_tecnica && file_exists(public_path('uploads/' . $curso->ficha_tecnica))) {
                // Eliminar el archivo anterior
                unlink(public_path('uploads/' . $curso->ficha_tecnica));
            }

            $path = $request->file('ficha_tecnica')->store('/archivos/fichas_tecnicas', 'custom_public'); // Guardar en storage/app/public/archivos/fichas_tecnicas

            // Actualizar el campo en el modelo
            $curso->ficha_tecnica = $path;
            $curso->save();
        }

        return back()->with('success', 'Ficha técnica subida correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
