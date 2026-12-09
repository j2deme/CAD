<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RegistroCapacitacionesExt;
use App\Models\Role;
use App\Support\Folio;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;


class RegistroCapacitacionesExtController extends Controller
{
    /**
     * Vista principal del módulo de capacitación externa.
     */
    public function dashboard()
    {
        return view('externa.dashboard');
    }

    private function redirectLegacy(Request $request, string $destino, array $parametros = []): \Illuminate\Http\RedirectResponse
    {
        $url = route($destino, $parametros);

        if ($request->getQueryString()) {
            $url .= '?'.$request->getQueryString();
        }

        return redirect()->to($url, 301);
    }

    public function redirectCreateLegacy(Request $request)
    {
        return $this->redirectLegacy($request, 'externa.registros.create');
    }

    public function redirectPropiosLegacy(Request $request)
    {
        return $this->redirectLegacy($request, 'externa.registros.propios.index');
    }

    public function redirectIndexLegacy(Request $request)
    {
        return $this->redirectLegacy($request, 'externa.registros.index');
    }

    public function redirectFiltrarLegacy(Request $request)
    {
        return $this->redirectLegacy($request, 'externa.registros.filtrar');
    }

    public function redirectConstanciaLegacy(Request $request, $registro)
    {
        return $this->redirectLegacy($request, 'externa.constancias.show', ['registro' => $registro]);
    }

    public function store(Request $request)
    {
        // Validación de los datos
        $validatedData = $request->validate([
            'nombre' => 'required|string|max:255',
            'apellido_paterno' => 'required|string|max:255',
            'apellido_materno' => 'nullable|string|max:255',
            'tipo_capacitacion' => 'required|string',
            'nombre_capacitacion' => 'required|string|max:255',
            'anio' => 'required|numeric|digits:4',
            'organismo' => 'required|string|max:255',
            'horas' => 'required|integer|min:30',
            'evidencia' => 'required|file|mimes:pdf|max:1024',
            'fecha_inicio' => 'required|date',
            'fecha_termino' => 'required|date',
        ]);

        // El correo siempre corresponde al usuario que captura; además se
        // conserva el vínculo con la cuenta para no depender del correo.
        $validatedData['correo'] = $request->user()->email;
        $validatedData['user_id'] = $request->user()->id;

        // Manejo del archivo
        if ($request->hasFile('evidencia')) {
            $file = $request->file('evidencia');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('evidencias', $filename, 'public');
            $validatedData['evidencia'] = $path;
        }

        // Almacenar los datos
        RegistroCapacitacionesExt::create($validatedData);

        // Redirigir al dashboard con mensaje de éxito
        return redirect()->route('externa.registros.index')->with('success', 'La capacitación se registró correctamente.');
    }

    public function index()
    {
        // Iniciar la consulta
        $query = RegistroCapacitacionesExt::query();

        // Aplicar búsqueda si existe
        if (request()->has('q')) {
            $searchTerm = request('q');
            $query->where(function($q) use ($searchTerm) {
                $q->where('nombre', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('apellido_paterno', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('apellido_materno', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('tipo_capacitacion', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('nombre_capacitacion', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('organismo', 'LIKE', "%{$searchTerm}%");
            });
        }

        // Obtener las capacitaciones con paginación
        $capacitaciones = $query->paginate(10);

        // Variables necesarias para la vista
        $user_roles = auth()->user()->roles->pluck('nombre')->toArray();
        $tipo_usuario = auth()->user()->tipo_usuario;

        return view('externa.datos', [
            'capacitaciones' => $capacitaciones,
            'user_roles' => $user_roles,
            'tipo_usuario' => $tipo_usuario,
            'search' => request('q')
        ]);
    }

    public function mis_capacitaciones()
{
    $user = auth()->user();
    $query = $this->delUsuario(RegistroCapacitacionesExt::query(), $user);

    // Aplicar búsqueda si existe
    if (request()->has('q')) {
        $searchTerm = request('q');
        $query->where(function($q) use ($searchTerm) {
            $q->where('nombre', 'LIKE', "%{$searchTerm}%")
              ->orWhere('apellido_paterno', 'LIKE', "%{$searchTerm}%")
              ->orWhere('apellido_materno', 'LIKE', "%{$searchTerm}%")
              ->orWhere('tipo_capacitacion', 'LIKE', "%{$searchTerm}%")
              ->orWhere('nombre_capacitacion', 'LIKE', "%{$searchTerm}%")
              ->orWhere('organismo', 'LIKE', "%{$searchTerm}%");
        });
    }

    // Aplicar filtros adicionales si existen
    if (request()->filled('tipo_capacitacion')) {
        $query->where('tipo_capacitacion', request('tipo_capacitacion'));
    }

    if (request()->filled('anio')) {
        $query->where('anio', request('anio'));
    }

    // Obtener las capacitaciones con paginación
    $capacitaciones = $query->paginate(10);

    // Variables necesarias para la vista
    $user_roles = $user->roles->pluck('nombre')->toArray();
    $tipo_usuario = $user->tipo_usuario;

    return view('externa.datos', [
        'capacitaciones' => $capacitaciones,
        'user_roles' => $user_roles,
        'tipo_usuario' => $tipo_usuario,
        'search' => request('q'),
        'is_mis_capacitaciones' => true // Agregar este parámetro
    ]);
}
    public function destroy(Request $request, $registro)
    {
        // Buscar la capacitación por ID
        $capacitacion = RegistroCapacitacionesExt::findOrFail($registro);

        // Una capacitación validada o rechazada no se puede eliminar: con
        // folio queda bloqueada para todos y el rechazo se conserva como
        // evidencia de la revisión.
        if ($capacitacion->folio || $capacitacion->estado !== RegistroCapacitacionesExt::ESTADO_PENDIENTE) {
            return redirect()->back()->with('error', 'No se puede eliminar una capacitación validada o rechazada.');
        }

        $user = $request->user();
        $esCoordinador = $user->roles
            ->pluck('nombre')
            ->map(fn ($nombre) => Role::normalizar($nombre))
            ->contains(fn ($nombre) => in_array($nombre, [
                Role::normalizar(Role::ADMIN),
                Role::normalizar(Role::CAD),
            ], true));

        $esPropietario = $capacitacion->user_id
            ? (int) $capacitacion->user_id === (int) $user->id
            : strcasecmp((string) $capacitacion->correo, (string) $user->email) === 0;

        if (!$esCoordinador && !$esPropietario) {
            abort(403, 'No puedes eliminar una capacitación que no te pertenece.');
        }

        // Eliminar el archivo de evidencia del almacenamiento (si existe)
        if ($capacitacion->evidencia) {
            Storage::disk('public')->delete($capacitacion->evidencia);
        }

        // Eliminar el registro de la base de datos
        $capacitacion->delete();

        return redirect()->back()->with('success', 'Capacitación eliminada exitosamente');
    }

    public function filtrar(Request $request)
{
    $query = RegistroCapacitacionesExt::query();

    // DETECTAR SI ES "MIS CAPACITACIONES" por la URL
    $currentUrl = url()->current();
    $isMisCapacitaciones = str_contains($currentUrl, 'mis-capacitaciones') ||
                          str_contains($currentUrl, 'mis_capacitaciones');

    // Si es "Mis Capacitaciones", filtrar por el usuario actual
    if ($isMisCapacitaciones) {
        $user = auth()->user();
        $query = $this->delUsuario($query, $user);
    }

    // Aplicar búsqueda si existe
    if ($request->filled('q')) {
        $searchTerm = $request->q;
        $query->where(function($q) use ($searchTerm) {
            $q->where('nombre', 'LIKE', "%{$searchTerm}%")
              ->orWhere('apellido_paterno', 'LIKE', "%{$searchTerm}%")
              ->orWhere('apellido_materno', 'LIKE', "%{$searchTerm}%")
              ->orWhere('tipo_capacitacion', 'LIKE', "%{$searchTerm}%")
              ->orWhere('nombre_capacitacion', 'LIKE', "%{$searchTerm}%")
              ->orWhere('organismo', 'LIKE', "%{$searchTerm}%");
        });
    }

    // Aplicar filtro por tipo de capacitación si está seleccionado
    if ($request->filled('tipo_capacitacion')) {
        $query->where('tipo_capacitacion', $request->tipo_capacitacion);
    }

    // Aplicar filtro por año si está seleccionado
    if ($request->filled('anio')) {
        $query->where('anio', $request->anio);
    }

    // Obtener las capacitaciones con paginación
    $capacitaciones = $query->paginate(10);

    // Variables necesarias para la vista
    $user_roles = auth()->user()->roles->pluck('nombre')->toArray();
    $tipo_usuario = auth()->user()->tipo_usuario;

    return view('externa.datos', [
        'capacitaciones' => $capacitaciones,
        'user_roles' => $user_roles,
        'tipo_usuario' => $tipo_usuario,
        'search' => $request->q
    ]);
}
    public function create()
    {
        $userEmail = auth()->check() ? auth()->user()->email : null;
        return view('externa.formulario', compact('userEmail'));
    }

    public function actualizarStatus(Request $request, $registro)
    {
        $request->validate([
            'comentario' => 'nullable|string|max:255',
        ]);

        $capacitacion = RegistroCapacitacionesExt::findOrFail($registro);

        if ($request->input('rechazado') === 'rechazado') {
            // El rechazo es un estado, no un folio.
            $capacitacion->estado = RegistroCapacitacionesExt::ESTADO_RECHAZADO;
            $capacitacion->folio = null;

            if ($request->filled('comentario')) {
                $capacitacion->comentario_revision = $request->comentario;
            }
        } elseif ($request->has('comentario')) {
            $capacitacion->comentario_revision = $request->comentario;
        }

        $capacitacion->save();

        return redirect()->back()->with('success', 'El estado de la capacitación se ha actualizado correctamente.');
    }

    public function actualizarFolio(Request $request, $registro)
    {
        $request->validate([
            'numero_folio' => 'nullable|string|max:255',
        ]);

        $capacitacion = RegistroCapacitacionesExt::findOrFail($registro);

        if ($request->input('rechazado') === 'rechazado') {
            $capacitacion->estado = RegistroCapacitacionesExt::ESTADO_RECHAZADO;
            $capacitacion->folio = null;
            $capacitacion->save();

            return redirect()->back()->with('success', 'La capacitación se ha marcado como rechazada.');
        }

        $numeroIngresado = (string) $request->input('numero_folio');

        if (str_contains(strtoupper($numeroIngresado), '/I-')) {
            return redirect()->back()->withErrors([
                'numero_folio' => 'No se permite el formato de instructor (/I-) en capacitaciones externas.',
            ]);
        }

        $folio = Folio::normalizar($numeroIngresado);

        if ($folio === null) {
            return redirect()->back()->withErrors([
                'numero_folio' => 'Escribe el número de registro completo (ej. 09-2026/004).',
            ]);
        }

        $capacitacion->folio = $folio;
        $capacitacion->estado = RegistroCapacitacionesExt::ESTADO_VALIDADO;
        $capacitacion->save();

        return redirect()->back()->with('success', 'El folio de la capacitación se ha actualizado correctamente.');
    }

    public function actualizarDatos(Request $request, $registro)
    {
        $request->validate([
            'accion' => 'nullable|in:comentario,validar,rechazar',
            'comentario' => 'nullable|string|max:255',
            'numero_folio' => 'nullable|string|max:255',
        ]);

        $capacitacion = RegistroCapacitacionesExt::findOrFail($registro);
        $accion = $request->input('accion');

        // Compatibilidad con formularios anteriores: si envían folio sin
        // acción explícita, se interpreta como validación.
        if ($accion === null) {
            $accion = $request->filled('numero_folio') ? 'validar' : 'comentario';
        }

        if ($accion === 'rechazar') {
            $capacitacion->estado = RegistroCapacitacionesExt::ESTADO_RECHAZADO;
            $capacitacion->folio = null;

            if ($request->filled('comentario')) {
                $capacitacion->comentario_revision = $request->comentario;
            }

            $capacitacion->save();

            return redirect()->back()->with('success', 'La capacitación se ha marcado como rechazada.');
        }

        if ($accion === 'validar') {
            $numeroIngresado = (string) $request->input('numero_folio');

            if (str_contains(strtoupper($numeroIngresado), '/I-')) {
                return redirect()->back()->withErrors([
                    'numero_folio' => 'No se permite el formato de instructor (/I-) en capacitaciones externas.',
                ]);
            }

            $folio = Folio::normalizar($numeroIngresado);

            if ($folio === null) {
                return redirect()->back()->withErrors([
                    'numero_folio' => 'Escribe el número de registro completo (ej. 09-2026/004).',
                ]);
            }

            $capacitacion->folio = $folio;
            $capacitacion->estado = RegistroCapacitacionesExt::ESTADO_VALIDADO;

            if ($request->filled('comentario')) {
                $capacitacion->comentario_revision = $request->comentario;
            }

            $capacitacion->save();

            return redirect()->back()->with('success', 'El folio se ha validado correctamente.');
        }

        if ($request->filled('comentario')) {
            $capacitacion->comentario_revision = $request->comentario;
        }

        $capacitacion->save();

        return redirect()->back()->with('success', 'El comentario se ha actualizado correctamente.');
    }

    /**
     * Restringe la consulta a los registros de la cuenta.
     *
     * Los registros nuevos se identifican por user_id. Los históricos sin
     * vínculo siguen resolviéndose por correo para no perder acceso.
     */
    private function delUsuario($query, $user)
    {
        return $query->where(function ($consulta) use ($user) {
            $consulta->where('user_id', $user->id)
                ->orWhere(function ($heredado) use ($user) {
                    $heredado->whereNull('user_id')
                        ->where('correo', $user->email);
                });
        });
    }
}
