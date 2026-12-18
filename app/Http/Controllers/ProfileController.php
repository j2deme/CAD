<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\DatoGeneral;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        if (Auth::id()) {

            return view('profile.edit', [
                'user' => $request->user(),
            ]);
        }
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        // Actualizar el email del usuario; si cambia, vuelve a quedar pendiente
        // de verificación y se envía un nuevo enlace.
        $user->fill($request->only('email'));
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        if ($user->wasChanged('email')) {
            $user->sendEmailVerificationNotification();
        }

        // Actualizar datos generales, creando el registro si la cuenta aún no lo tiene.
        $datos_generales = $user->datoGeneral ?? new DatoGeneral(['user_id' => $user->id]);
        $datos_generales->fill([
            'nombre' => $request->input('nombre'),
            'apellido_paterno' => $request->input('apellidoP'),
            'apellido_materno' => $request->input('apellidoM'),
            'fecha_nacimiento' => $request->input('fecha_nacimiento'),
            'curp' => $request->input('curp'),
            'rfc' => $request->input('rfc'),
            'telefono' => $request->input('telefono'),
        ]);
        $datos_generales->save();

        // Manejar el archivo PDF del CVU solo si la cuenta tiene perfil de instructor.
        if ($request->hasFile('cvu') && $request->file('cvu')->isValid()) {
            $instructor = $user->instructor;

            if ($instructor) {
                // Si el usuario ya tiene un CVU almacenado, eliminarlo primero
                if ($instructor->cvu && file_exists(public_path('uploads/'.$instructor->cvu))) {
                    // Eliminar el archivo anterior
                    unlink(public_path('uploads/'.$instructor->cvu));
                }

                $path = $request->file('cvu')->store('/archivos/cvu', 'custom_public'); // Guardar en storage/app/public/cvus
                $instructor->cvu = $path;
                $instructor->save();
            }
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }



    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::route('home');
    }
}
