<?php

namespace App\Http\Controllers;

use App\Models\Curso;
use App\Models\Departamento;
use App\Models\Role;
use App\Models\User;
use App\Models\user_role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DepartamentoController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $departamentos = Departamento::with(['user.datos_generales'])->get();
        return view('vistas.departamentos.index', compact('departamentos'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $role = Role::where('nombre', Role::JEFE_DEPARTAMENTO)->first();
        if (!$role) {
            return redirect()->route('departamentos.index')->with('error', 'Rol "Jefe departamento" no encontrado.');
        }

        $usuarios = user_role::with('user.datos_generales')
            ->where('role_id', $role->id)
            ->whereNotIn('user_id', Departamento::whereNotNull('user_id')->pluck('user_id'))
            ->get()
            ->unique('user_id');

        return view('vistas.departamentos.create', compact('usuarios'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'jefe_departamento' => 'required|exists:users,id',
        ]);

        // Verificar si el usuario ya está asignado a otro departamento
        if (Departamento::where('user_id', $request->jefe_departamento)->exists()) {
            return back()->with('error', 'El usuario ya está asignado a otro departamento.');
        }

        DB::transaction(function () use ($request) {
            $departamento = new Departamento();
            $departamento->nombre = $request->nombre;
            $departamento->user_id = $request->jefe_departamento;
            $departamento->save();

            $this->sincronizarJefe($departamento, (int) $request->jefe_departamento);
        });

        return redirect()->route('departamentos.index')->with('success', 'Departamento creado correctamente.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $departamento = Departamento::with('user.datos_generales')->find($id);
        if (!$departamento) {
            return redirect()->route('departamentos.index')->with('error', 'Departamento no encontrado.');
        }

        $cursos = Curso::where('departamento_id', $id)->get();
        return view('vistas.departamentos.show', compact('cursos', 'departamento'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Departamento $departamento)
    {
        $role = Role::where('nombre', Role::JEFE_DEPARTAMENTO)->first();
        if (!$role) {
            return redirect()->route('departamentos.index')->with('error', 'Rol "Jefe departamento" no encontrado.');
        }

        $usuarios = user_role::with('user.datos_generales')
            ->where('role_id', $role->id)
            ->whereNotIn('user_id', Departamento::whereNotNull('user_id')
                ->where('id', '!=', $departamento->id)
                ->pluck('user_id'))
            ->get()
            ->unique('user_id');

        return view('vistas.departamentos.edit', compact('departamento', 'usuarios'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Departamento $departamento)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'jefe_departamento' => 'required|exists:users,id',
        ]);

        // Verificar si el usuario ya está asignado a otro departamento, excluyendo el departamento actual
        $usuarioAsignado = Departamento::where('user_id', $request->jefe_departamento)
            ->where('id', '!=', $departamento->id) // Excluir el departamento actual
            ->exists();

        if ($usuarioAsignado) {
            return back()->with('error', 'El usuario ya está asignado a otro departamento.');
        }

        DB::transaction(function () use ($request, $departamento) {
            $departamento->nombre = $request->nombre;
            $departamento->user_id = $request->jefe_departamento;
            $departamento->save();

            $this->sincronizarJefe($departamento, (int) $request->jefe_departamento);
        });

        return redirect(route('departamentos.index'))->with('success', 'Departamento actualizado correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Departamento $departamento)
    {
        // Verificar si hay un jefe asignado al departamento
        if ($departamento->user_id) {
            return redirect()->route('departamentos.index')->with('error', 'No se puede eliminar este departamento porque tiene un jefe asignado.');
        }

        // Verificar si hay cursos asociados al departamento
        if ($departamento->cursos()->count() > 0) {
            return redirect()->route('departamentos.index')->with('error', 'No se puede eliminar este departamento porque tiene cursos asociados.');
        }

        // Verificar si hay datos generales asociados al departamento
        if ($departamento->datosGenerales()->count() > 0) {
            return redirect()->route('departamentos.index')->with('error', 'No se puede eliminar este departamento porque tiene usuarios asociados.');
        }

        // Eliminar el departamento
        $departamento->delete();

        return redirect(route('departamentos.index'))->with('success', 'Departamento eliminado correctamente.');
    }

    /**
     * Mantiene alineada la adscripción del jefe con el departamento que encabeza
     * y garantiza que conserve el rol correspondiente.
     */
    private function sincronizarJefe(Departamento $departamento, int $userId): void
    {
        $usuario = User::with(['datos_generales', 'roles'])->find($userId);
        if (!$usuario) {
            return;
        }

        if ($usuario->datos_generales) {
            $usuario->datos_generales->departamento_id = $departamento->id;
            $usuario->datos_generales->save();
        }

        $esJefe = $usuario->roles->contains(function ($rol) {
            return Role::normalizar($rol->nombre) === Role::normalizar(Role::JEFE_DEPARTAMENTO);
        });

        if (!$esJefe) {
            $role = Role::where('nombre', Role::JEFE_DEPARTAMENTO)->first();
            if ($role) {
                $usuario->roles()->syncWithoutDetaching([$role->id]);
            }
        }
    }
}
