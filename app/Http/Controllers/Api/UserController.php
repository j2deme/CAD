<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Devuelve el usuario autenticado mediante el token de Sanctum.
     */
    public function __invoke(Request $request)
    {
        return $request->user();
    }
}
