<?php

namespace App\Http\Controllers;

use App\Models\Departamento;
use App\Models\SolicitudCurso;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SolicitarCursoController extends Controller
{
    public function redirectAdminLegacy(\Illuminate\Http\Request $request)
    {
        $destino = route('solicitudes.index');
        if ($request->getQueryString()) {
            $destino .= '?'.$request->getQueryString();
        }

        return redirect()->to($destino, 301);
    }

    public function redirectShowLegacy(string $solicitud, \Illuminate\Http\Request $request)
    {
        $destino = route('solicitudes.show', ['solicitud' => $solicitud]);
        if ($request->getQueryString()) {
            $destino .= '?'.$request->getQueryString();
        }

        return redirect()->to($destino, 301);
    }

    public function redirectCreateLegacy(\Illuminate\Http\Request $request)
    {
        $destino = route('solicitudes.create');
        if ($request->getQueryString()) {
            $destino .= '?'.$request->getQueryString();
        }

        return redirect()->to($destino, 301);
    }

    public function redirectOwnLegacy(\Illuminate\Http\Request $request)
    {
        $destino = route('solicitudes.propias.index');
        if ($request->getQueryString()) {
            $destino .= '?'.$request->getQueryString();
        }

        return redirect()->to($destino, 301);
    }

    /**
     * ADMIN: Ver todas las solicitudes DNC
     */
    public function admin_index(Request $request)
    {
        if (Auth::id()) {
            $query = SolicitudCurso::query();

            // Filtro por texto libre
            if ($request->filled('q')) {
                $q = $request->q;
                $query->where(function ($subquery) use ($q) {
                    $subquery->where('nombre', 'like', "%{$q}%")
                             ->orWhere('objetivo', 'like', "%{$q}%")
                             ->orWhere('instructor_propuesto', 'like', "%{$q}%")
                             ->orWhere('contacto_propuesto', 'like', "%{$q}%");
                });
            }

            // Filtro por prioridad
            if ($request->filled('prioridad')) {
                $query->where('prioridad', $request->prioridad);
            }

            // Filtro por estatus
            if ($request->filled('estatus')) {
                $query->where('estatus', $request->estatus);
            }

            // Filtro por departamento
            if ($request->filled('departamento')) {
                $query->where('departamento_id', $request->departamento);
            }

            // Contadores
            $totalSolicitudes = SolicitudCurso::count();
            $totalFiltradas = $query->count();

            // Orden descendente
            $solicitarCursos = $query->orderBy('id', 'desc')->get();

            // Para el select de departamentos
            $departamentos = \App\Models\Departamento::all();

            return view('vistas.DNC.admin.index', compact(
                'solicitarCursos',
                'departamentos',
                'totalSolicitudes',
                'totalFiltradas'
            ));
        }
    }

    /**
     * JEFE DEPARTAMENTO: Ver solo sus solicitudes
     */
    public function jefe_departamento_index(Request $request)
    {
        if (Auth::id()) {
            $query = SolicitudCurso::where('user_id', Auth::id());

            // Filtro por texto libre
            if ($request->filled('q')) {
                $q = $request->q;
                $query->where(function ($subquery) use ($q) {
                    $subquery->where('nombre', 'like', "%{$q}%")
                             ->orWhere('objetivo', 'like', "%{$q}%")
                             ->orWhere('instructor_propuesto', 'like', "%{$q}%")
                             ->orWhere('contacto_propuesto', 'like', "%{$q}%");
                });
            }

            // Filtro por prioridad
            if ($request->filled('prioridad')) {
                $query->where('prioridad', $request->prioridad);
            }

            // Filtro por estatus
            if ($request->filled('estatus')) {
                $query->where('estatus', $request->estatus);
            }

            // Filtro por departamento (opcional)
            if ($request->filled('departamento')) {
                $query->where('departamento_id', $request->departamento);
            }

            // Contadores solo del usuario
            $totalSolicitudes = SolicitudCurso::where('user_id', Auth::id())->count();
            $totalFiltradas = $query->count();

            // Orden descendente
            $solicitarCursos = $query->orderBy('id', 'desc')->get();

            // Para el select de departamentos (si lo usas)
            $departamentos = \App\Models\Departamento::all();

            return view('vistas.DNC.jefe_departamento.index', compact(
                'solicitarCursos',
                'departamentos',
                'totalSolicitudes',
                'totalFiltradas'
            ));
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('vistas.DNC.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required',
            'objetivo' => 'required',
            'instructor' => 'required',
            'contacto_instructor' => 'required',
            'participantes' => 'required|integer|min:1',
            'prioridad' => 'required',
            'origen' => 'required',
            'requerimientos' => 'required',
        ]);

        $departamentoId = $this->departamentoDelUsuario(auth()->user());

        if (!$departamentoId) {
            return back()
                ->with('error', 'Tu usuario no tiene un departamento asignado. Contacta al administrador.')
                ->withInput();
        }

        $solicitud = new SolicitudCurso();
        $solicitud->user_id = auth()->user()->id;
        $solicitud->departamento_id = $departamentoId;
        $solicitud->nombre = $request->nombre;
        $solicitud->objetivo = $request->objetivo;
        $solicitud->instructor_propuesto = $request->instructor;
        $solicitud->contacto_propuesto = $request->contacto_instructor;
        $solicitud->num_participantes = $request->participantes;
        $solicitud->prioridad = $request->prioridad;
        $solicitud->origen = $request->origen;
        $solicitud->requerimientos = $request->requerimientos;

        $solicitud->save();

        return redirect(route('solicitudes.propias.index'));
    }

    /**
     * Display the specified resource.
     */
    public function show($solicitud)
    {
        $solicitarcurso = SolicitudCurso::with(['user.datos_generales', 'departamento'])->findOrFail($solicitud);
        $usuario = auth()->user();

        if (!$this->esAdmin($usuario) && $solicitarcurso->user_id !== $usuario->id) {
            return redirect()->route('inicio')->with('error', 'No tienes acceso a esta solicitud.');
        }

        return view('vistas.DNC.show', compact('solicitarcurso'));
    }

    /**
     * Cambiar estatus a “negado”.
     */
    public function negar($solicitud)
    {
        $solicitarcurso = SolicitudCurso::findOrFail($solicitud);
        $solicitarcurso->estatus = 1;
        $solicitarcurso->save();

        return redirect(route('solicitudes.index'));
    }

    /**
     * Eliminar solicitud
     */
    public function destroy($solicitud)
    {
        $solicitarcurso = SolicitudCurso::findOrFail($solicitud);
        $usuario = auth()->user();

        if (!$this->esAdmin($usuario) && $solicitarcurso->user_id !== $usuario->id) {
            return redirect()->route('inicio')->with('error', 'No tienes acceso a esta solicitud.');
        }

        $solicitarcurso->delete();

        return redirect(route('solicitudes.propias.index'));
    }

    /**
     * Determina el departamento al que pertenece la solicitud: primero la
     * jefatura que encabeza el usuario y, si no, su adscripción.
     */
    private function departamentoDelUsuario(User $usuario): ?int
    {
        $jefatura = Departamento::where('user_id', $usuario->id)->value('id');
        if ($jefatura) {
            return (int) $jefatura;
        }

        return $usuario->datos_generales?->departamento_id;
    }

    /**
     * Indica si el usuario tiene un rol administrativo (admin o CAD).
     */
    private function esAdmin(User $usuario): bool
    {
        return $usuario->roles->contains(function ($rol) {
            return in_array(Role::normalizar($rol->nombre), [
                Role::normalizar(Role::ADMIN),
                Role::normalizar(Role::CAD),
            ], true);
        });
    }
}
