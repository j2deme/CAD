<?php

namespace App\Http\Controllers;

use App\Models\cursos_instructore;
use App\Models\cursos_participante;
use App\Models\Departamento;
use App\Models\Participante;
use App\Models\Role;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;

class UsuarioController extends Controller
{
    public function redirectEditLegacy(string $id, \Illuminate\Http\Request $request)
    {
        $destino = route('usuarios.edit', ['usuario' => $id]);
        if ($request->getQueryString()) {
            $destino .= '?'.$request->getQueryString();
        }

        return redirect()->to($destino, 301);
    }

    public function redirectShowLegacy(string $id, \Illuminate\Http\Request $request)
    {
        $destino = route('usuarios.show', ['usuario' => $id]);
        if ($request->getQueryString()) {
            $destino .= '?'.$request->getQueryString();
        }

        return redirect()->to($destino, 301);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
{
    // Usuario actual
    $user = Auth::user();

    // Filtros del buscador
    $busqueda = $request->input('busqueda');
    $filtroDepartamento = $request->input('departamento');
    $filtroEstatus = $request->input('estatus');
    $filtroRol = $request->input('rol');

    $usuarios = User::with(['datos_generales.departamento', 'roles'])
        ->when($busqueda, function ($query, $busqueda) {
            $query->whereHas('datos_generales', function ($subQuery) use ($busqueda) {
                $subQuery->where('nombre', 'like', "%{$busqueda}%")
                    ->orWhere('apellido_paterno', 'like', "%{$busqueda}%")
                    ->orWhere('apellido_materno', 'like', "%{$busqueda}%")
                    ->orWhereHas('departamento', function ($depQuery) use ($busqueda) {
                        $depQuery->where('nombre', 'like', "%{$busqueda}%");
                    });
            })
            ->orWhere('email', 'like', "%{$busqueda}%");
        })
        ->when($filtroDepartamento, function ($query, $filtroDepartamento) {
            $query->whereHas('datos_generales.departamento', function ($sub) use ($filtroDepartamento) {
                $sub->where('id', $filtroDepartamento);
            });
        })
        ->when($filtroEstatus !== null && $filtroEstatus !== '', function ($query) use ($filtroEstatus) {
            $query->where('estatus', $filtroEstatus);
        })
        ->when($filtroRol, function ($query, $filtroRol) {
    $query->whereHas('roles', function ($sub) use ($filtroRol) {
        $sub->where('roles.id', $filtroRol);
    });
})
        ->whereHas('datos_generales')
        ->get()
        ->sortBy(function ($usuario) {
            return strtolower(
                ($usuario->datos_generales->nombre ?? '') . ' ' .
                ($usuario->datos_generales->apellido_paterno ?? '') . ' ' .
                ($usuario->datos_generales->apellido_materno ?? '')
            );
        });

    // Variables necesarias para los selects
    $departamentos = Departamento::orderBy('nombre')->get();
    $roles = Role::orderBy('nombre')->get();

    // Retornamos todo al blade
    return view('vistas.usuarios.index', compact(
        'usuarios',
        'busqueda',
        'departamentos',
        'roles',
        'filtroDepartamento',
        'filtroEstatus',
        'filtroRol'
    ));
}


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Lógica de creación si es necesario
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request) {}

    /**
     * Display the specified resource.
     */
    public function show(User $usuario)
    {
        try {
            // Buscar el participante usando el user_id, no el id directamente
            $participante = Participante::where('user_id', $usuario->id)->first();

            $cursos = [];
            if ($participante) {
                $cursos = cursos_participante::with('curso')->where('participante_id', $participante->id)->orderBy('id', 'desc')->get();
            }

            return view('vistas.usuarios.show', compact('usuario', 'cursos'));
        } catch (\Exception $e) {
            // Si ocurre un error, redirigir al inicio con el mensaje de error
            return redirect()->route('inicio')->with('error', 'Usuario no encontrado o error al cargar los datos.');
        }
    }

    public function edit(User $usuario)
    {
        try {
            $departamentos = Departamento::all();
            $roles = Role::all();

            return view('vistas.usuarios.edit', compact('usuario', 'departamentos', 'roles'));
        } catch (\Exception $e) {
            // Si ocurre un error, redirigir al inicio con el mensaje de error
            return redirect()->route('inicio')->with('error', 'Error al cargar los datos del usuario.');
        }
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $usuario)
    {
        $id = $usuario->id;
        // Validación de los datos de entrada
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'apellidoP' => 'nullable|string|max:255',
            'apellidoM' => 'nullable|string|max:255',
            'fecha_nacimiento' => 'nullable|date',
            'curp' => 'nullable|string|max:18',
            'rfc' => 'nullable|string|max:13',
            'telefono' => 'nullable|string|max:15',
            'departamento' => 'required|exists:departamentos,id',
            'tipo_usuario' => 'required|integer|in:1,2,3',
            'email' => 'required|email|unique:users,email,' . $id, // Excluir el email actual de la validación
            'password' => 'nullable|string|min:8|confirmed', // La contraseña es opcional, pero debe ser confirmada si se incluye
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,id', // Validación para cada rol
        ]);

        $usuario = User::with(['datos_generales', 'roles'])->findOrFail($id);
        $nuevoDepartamentoId = (int) $validated['departamento'];

        // Departamento del que el usuario es jefe actualmente (si aplica)
        $departamentoActualJefe = Departamento::where('user_id', $usuario->id)->first();

        // Si el usuario quedará como jefe, el departamento destino debe estar libre
        $rolJefe = Role::where('nombre', Role::JEFE_DEPARTAMENTO)->first();
        $rolesSolicitados = $request->filled('roles') ? $validated['roles'] : [];
        $seraJefe = $rolJefe && in_array($rolJefe->id, $rolesSolicitados);

        if ($seraJefe) {
            $destinoOcupado = Departamento::where('id', $nuevoDepartamentoId)
                ->whereNotNull('user_id')
                ->where('user_id', '!=', $usuario->id)
                ->exists();

            if ($destinoOcupado) {
                return back()
                    ->with('error', 'El departamento seleccionado ya tiene un jefe asignado.')
                    ->withInput();
            }
        }

        // Actualizar el usuario
        $usuario->email = $validated['email'];
        $usuario->tipo = $validated['tipo_usuario'];

        if ($request->filled('password')) {
            $usuario->password = Hash::make($validated['password']);
        }
        $usuario->save();

        // Actualizar los datos generales
        $datosGenerales = $usuario->datos_generales ?? new \App\Models\Datos_generale(['user_id' => $usuario->id]);
        $datosGenerales->nombre = $validated['nombre'];
        $datosGenerales->apellido_paterno = $validated['apellidoP'] ?? null;
        $datosGenerales->apellido_materno = $validated['apellidoM'] ?? null;
        $datosGenerales->fecha_nacimiento = $validated['fecha_nacimiento'] ?? null;
        $datosGenerales->curp = $validated['curp'] ?? null;
        $datosGenerales->rfc = $validated['rfc'] ?? null;
        $datosGenerales->telefono = $validated['telefono'] ?? null;
        $datosGenerales->departamento_id = $validated['departamento'];
        $datosGenerales->save();

        // Asignar roles al usuario
        $role_instructor = Role::where('nombre', Role::INSTRUCTOR)->first();
        if ($request->filled('roles')) {
            $usuario->roles()->sync($validated['roles']);

            if ($role_instructor && in_array($role_instructor->id, $validated['roles'])) {
                // Si el usuario no tiene un registro de instructor, lo crea
                if (!$usuario->instructor()->exists()) {
                    $usuario->instructor()->create(['user_id' => $usuario->id]);
                }
            }
        } else {
            $usuario->roles()->detach();
        }

        // Mantener sincronizada la jefatura con la adscripción del usuario
        $usuario->refresh();
        $esJefe = $usuario->roles->contains(function ($rol) {
            return Role::normalizar($rol->nombre) === Role::normalizar(Role::JEFE_DEPARTAMENTO);
        });

        if ($esJefe) {
            // Liberar la jefatura anterior cuando el usuario cambia de departamento
            if ($departamentoActualJefe && $departamentoActualJefe->id !== $nuevoDepartamentoId) {
                $departamentoActualJefe->user_id = null;
                $departamentoActualJefe->save();
            }

            $nuevoDepartamento = Departamento::find($nuevoDepartamentoId);
            if ($nuevoDepartamento && !$nuevoDepartamento->user_id) {
                $nuevoDepartamento->user_id = $usuario->id;
                $nuevoDepartamento->save();
            }
        } elseif ($departamentoActualJefe) {
            // El usuario dejó de tener el rol de jefe
            $departamentoActualJefe->user_id = null;
            $departamentoActualJefe->save();
        }

        return Redirect::route('usuarios.show', $usuario->id)->with('status', 'Usuario actualizado correctamente');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function activar($usuario)
    {
        try {
            if (! $usuario instanceof User) {
                $usuario = User::findOrFail($usuario);
            }
            $usuario->estatus = true;
            $usuario->save();

            return redirect(route('usuarios.show', $usuario))->with('success', 'Usuario activado correctamente');
        } catch (\Exception $e) {
            // Si ocurre un error, redirigir al inicio con el mensaje de error
            return redirect()->route('inicio')->with('error', 'Error al activar el usuario.');
        }
    }

    public function desactivar($usuario)
    {
        try {
            if (! $usuario instanceof User) {
                $usuario = User::findOrFail($usuario);
            }
            $usuario->estatus = false;
            $usuario->save();

            return redirect(route('usuarios.show', $usuario))->with('success', 'Usuario desactivado correctamente');
        } catch (\Exception $e) {
            // Si ocurre un error, redirigir al inicio con el mensaje de error
            return redirect()->route('inicio')->with('error', 'Error al desactivar el usuario.');
        }
    }
}
