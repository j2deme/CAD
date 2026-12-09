<?php

namespace App\Http\Controllers;

use App\Models\Curso;
use App\Models\CursoInstructor;
use App\Models\CursoParticipante;
use App\Models\Departamento;
use App\Models\Encuesta;
use App\Models\Participante;
use App\Models\Role;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EncuestaController extends Controller
{
    // Muestra el formulario de la encuesta
    public function formulario($curso)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        $curso = Curso::findOrFail($curso);
        $participante = $user->participante;

        if (!$participante) {
            return redirect()->route('inicio')
                ->with('error', 'No tienes perfil de participante para contestar la encuesta.');
        }

        // Solo los participantes inscritos en el curso pueden contestar
        if (!$this->estaInscrito($curso->id, $participante->id)) {
            return redirect()->route('inicio')
                ->with('error', 'No estás inscrito en este curso.');
        }

        // Verificar si ya existe una encuesta para el participante y el curso
        $encuesta = Encuesta::where('participante_id', $participante->id)
                            ->where('curso_id', $curso->id)
                            ->first();
        if ($encuesta) {
            return redirect()->route('cursos.terminados.show', $curso->id)->with('success', 'Encuesta ya contestada');
        }

        return view('vistas.encuesta.formulario', compact('curso', 'participante'));
    }

    public function store(Request $request)
    {
        // Validación de las respuestas
        $request->validate([
            'curso_id' => 'required|exists:cursos,id',
            // Validar las respuestas de las secciones
            'evento_expectativas' => 'required|integer|between:1,5',
            'evento_objetivo' => 'required|integer|between:1,5',
            'instructor_dudas' => 'required|integer|between:1,5',
            'contenidos_material' => 'required|integer|between:1,5',
            'contenidos_curso' => 'required|integer|between:1,5',
            'condiciones_adecuadas' => 'required|integer|between:1,5',
            'personal_organizador' => 'required|integer|between:1,5',
            'instructor_habilidad' => 'required|integer|between:1,5',
            'instructor_exposicion' => 'required|integer|between:1,5',
            'instructor_aclara' => 'required|integer|between:1,5',
            'competencias_desarrolladas' => 'required|integer|between:1,5',
            'competencias_adquiridas' => 'required|integer|between:1,5',
            'competencias_comprension' => 'required|integer|between:1,5',
            'participacion' => 'required|boolean',
            'comentarios' => 'nullable|string',
        ]);


        // El participante se toma de la sesión para evitar suplantaciones
        $participante = $request->user()?->participante;

        if (!$participante) {
            return redirect()->route('inicio')
                ->with('error', 'No tienes perfil de participante para contestar la encuesta.');
        }

        // Solo los participantes inscritos en el curso pueden contestar
        if (!$this->estaInscrito((int) $request->curso_id, $participante->id)) {
            return redirect()->route('inicio')
                ->with('error', 'No estás inscrito en este curso.');
        }

        // Evitar encuestas duplicadas para el mismo curso
        $existente = Encuesta::where('curso_id', $request->curso_id)
            ->where('participante_id', $participante->id)
            ->first();

        if ($existente) {
            return redirect()->route('cursos.terminados.show', $request->curso_id)
                ->with('success', 'Encuesta ya contestada');
        }

        // Crear un nuevo registro de encuesta
        $encuesta = new Encuesta();
        $encuesta->curso_id = $request->curso_id;
        $encuesta->participante_id = $participante->id;

        // Guardar las respuestas de las secciones
        $encuesta->evento_expectativas = $request->evento_expectativas;
        $encuesta->evento_objetivo = $request->evento_objetivo;
        $encuesta->instructor_dudas = $request->instructor_dudas;
        $encuesta->contenidos_material = $request->contenidos_material;
        $encuesta->contenidos_curso = $request->contenidos_curso;
        $encuesta->condiciones_adecuadas = $request->condiciones_adecuadas;
        $encuesta->personal_organizador = $request->personal_organizador;

        // Sección 2
        $encuesta->instructor_habilidad = $request->instructor_habilidad;
        $encuesta->instructor_exposicion = $request->instructor_exposicion;
        $encuesta->instructor_aclara = $request->instructor_aclara;

        // Sección 3
        $encuesta->competencias_desarrolladas = $request->competencias_desarrolladas;
        $encuesta->competencias_adquiridas = $request->competencias_adquiridas;
        $encuesta->competencias_comprension = $request->competencias_comprension;

        // Participación
        $encuesta->participacion = $request->participacion;

        // Comentario (opcional)
        $encuesta->comentario = $request->comentarios;

        // Guardar el registro en la base de datos
        $encuesta->save();

        // Retornar una respuesta o redirigir al administrador
        return redirect()->route('cursos.terminados.index')->with('success', 'Encuesta contestada correctamente');
    }

    public function resultados($curso)
    {
        $curso = Curso::findOrFail($curso);
        $this->autorizarConsultaResultados($curso);

        // Obtener las encuestas para un curso específico
        $encuestas = Encuesta::where('curso_id', $curso->id)->get();

        // Inicializar los resultados para cada pregunta
        $resultados = $this->inicializarResultados();

        // Contar las respuestas de las encuestas
        foreach ($encuestas as $encuesta) {
            $this->contarRespuestas($resultados, $encuesta);
        }

        // Obtener los IDs de los participantes inscritos en el curso
        $participantesIds = CursoParticipante::where('curso_id', $curso->id)->pluck('participante_id');

        // Obtener los usuarios con sus departamentos
        $usuarios = Participante::with(['user.datoGeneral.departamento'])->whereIn('id', $participantesIds)->get();

        $departamentos = $usuarios->groupBy(function ($usuario) {
            return $usuario->user?->datoGeneral?->departamento?->nombre ?? 'Sin departamento';
        })->map(function ($group) {
            return $group->count();
        });

        // Pasar los resultados, curso y departamentos a la vista
        return view('vistas.encuesta.resultados', compact('resultados', 'curso', 'departamentos', 'encuestas'));
    }

    /**
     * Compatibilidad de URIs: /encuesta/{curso} → /encuestas/{curso}.
     */
    public function redirectFormularioLegacy(Request $request, $curso)
    {
        return $this->redirectLegacy($request, 'encuestas.formulario', ['curso' => $curso]);
    }

    /**
     * Compatibilidad de URIs: /encuestas/resultados/{curso} → /encuestas/{curso}/resultados.
     */
    public function redirectResultadosLegacy(Request $request, $curso)
    {
        return $this->redirectLegacy($request, 'encuestas.resultados', ['curso' => $curso]);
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
     * Verifica que el usuario pueda consultar los resultados de un curso.
     *
     * Pueden consultarlos la coordinación (admin/CAD/subdirector), el jefe
     * del departamento al que pertenece el curso y los instructores del curso.
     */
    private function autorizarConsultaResultados(Curso $curso): void
    {
        $user = Auth::user();

        if (!$user) {
            abort(403);
        }

        $roles = $user->roles
            ->pluck('nombre')
            ->map(fn ($nombre) => Role::normalizar($nombre));

        $rolesGestion = [
            Role::normalizar(Role::ADMIN),
            Role::normalizar(Role::CAD),
            Role::normalizar(Role::SUBDIRECTOR),
        ];

        if ($roles->contains(fn ($rol) => in_array($rol, $rolesGestion, true))) {
            return;
        }

        $esInstructor = $user->instructor
            && CursoInstructor::where('curso_id', $curso->id)
                ->where('instructor_id', $user->instructor->id)
                ->exists();

        if ($esInstructor) {
            return;
        }

        $esJefeDepartamento = $curso->departamento_id
            && Departamento::where('id', $curso->departamento_id)
                ->where('user_id', $user->id)
                ->exists();

        if ($esJefeDepartamento) {
            return;
        }

        abort(403, 'No tienes acceso a los resultados de esta encuesta.');
    }

    /**
     * Indica si el participante está inscrito en el curso.
     */
    private function estaInscrito(int $cursoId, int $participanteId): bool
    {
        return CursoParticipante::where('curso_id', $cursoId)
            ->where('participante_id', $participanteId)
            ->exists();
    }

    /**
     * Inicializar los resultados para cada pregunta.
     */
    private function inicializarResultados()
    {
        return [
            'evento_expectativas' => [0, 0, 0, 0, 0],
            'evento_objetivo' => [0, 0, 0, 0, 0],
            'instructor_dudas' => [0, 0, 0, 0, 0],
            'contenidos_material' => [0, 0, 0, 0, 0],
            'contenidos_curso' => [0, 0, 0, 0, 0],
            'condiciones_adecuadas' => [0, 0, 0, 0, 0],
            'personal_organizador' => [0, 0, 0, 0, 0],
            'instructor_habilidad' => [0, 0, 0, 0, 0],
            'instructor_exposicion' => [0, 0, 0, 0, 0],
            'instructor_aclara' => [0, 0, 0, 0, 0],
            'competencias_desarrolladas' => [0, 0, 0, 0, 0],
            'competencias_adquiridas' => [0, 0, 0, 0, 0],
            'competencias_comprension' => [0, 0, 0, 0, 0],
            'participacion' => [0, 0],
        ];
    }

    /**
     * Contar las respuestas de una encuesta y acumular los resultados.
     */
    private function contarRespuestas(&$resultados, $encuesta)
    {
        $resultados['evento_expectativas'][$this->indice($encuesta->evento_expectativas)]++;
        $resultados['evento_objetivo'][$this->indice($encuesta->evento_objetivo)]++;
        $resultados['instructor_dudas'][$this->indice($encuesta->instructor_dudas)]++;
        $resultados['contenidos_material'][$this->indice($encuesta->contenidos_material)]++;
        $resultados['contenidos_curso'][$this->indice($encuesta->contenidos_curso)]++;
        $resultados['condiciones_adecuadas'][$this->indice($encuesta->condiciones_adecuadas)]++;
        $resultados['personal_organizador'][$this->indice($encuesta->personal_organizador)]++;
        $resultados['instructor_habilidad'][$this->indice($encuesta->instructor_habilidad)]++;
        $resultados['instructor_exposicion'][$this->indice($encuesta->instructor_exposicion)]++;
        $resultados['instructor_aclara'][$this->indice($encuesta->instructor_aclara)]++;
        $resultados['competencias_desarrolladas'][$this->indice($encuesta->competencias_desarrolladas)]++;
        $resultados['competencias_adquiridas'][$this->indice($encuesta->competencias_adquiridas)]++;
        $resultados['competencias_comprension'][$this->indice($encuesta->competencias_comprension)]++;
        $resultados['participacion'][$encuesta->participacion == '1' ? 0 : 1]++;
    }

    /**
     * Convierte una respuesta (1-5) en un índice de arreglo válido.
     */
    private function indice($valor): int
    {
        return max(1, min(5, (int) $valor)) - 1;
    }

}
