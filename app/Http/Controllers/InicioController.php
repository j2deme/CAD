<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\User;

use Illuminate\Support\Facades\Auth;

class InicioController extends Controller
{
    /**
     * Punto de entrada público: redirige a la sesión activa o muestra el login.
     */
    public function home()
    {
        if (Auth::check()) {
            return redirect()->route('inicio');
        }

        return view('auth.login');
    }

    public function index(){
        if (Auth::check()) {
            return view('layouts.dashboard');
        }
    }
}
