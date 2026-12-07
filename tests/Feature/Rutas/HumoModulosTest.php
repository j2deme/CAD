<?php

namespace Tests\Feature\Rutas;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Pruebas de humo mínimas por módulo (fase 0).
 *
 * No sustituyen una suite funcional: solo comprueban que cada área principal
 * sigue resolviendo sin errores de servidor después de la higiene de rutas.
 */
class HumoModulosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_las_paginas_publicas_responden(): void
    {
        // La raíz muestra el formulario de acceso cuando no hay sesión.
        $this->get('/')->assertOk()->assertViewIs('auth.login');
        $this->get(route('login'))->assertOk();
    }

    public function test_la_raiz_redirige_al_inicio_con_sesion(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN);

        $this->actingAs($admin)
            ->get('/')
            ->assertRedirect(route('inicio'));
    }

    public function test_un_administrador_puede_abrir_los_modulos_principales(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN);

        $rutas = [
            'inicio',
            'documentacion.index',
            'cursos.index',
            'solicitudes.index',
            'usuarios.index',
            'periodos.index',
            'departamentos.index',
            'diplomados.index',
            'externa.index',
        ];

        foreach ($rutas as $nombre) {
            $response = $this->actingAs($admin)->get(route($nombre));
            $this->assertTrue(
                $response->isOk(),
                "La ruta '{$nombre}' respondió {$response->status()}."
            );
        }
    }

    private function usuarioConRol(string $nombreRol): User
    {
        $rol = Role::create(['nombre' => $nombreRol]);

        $usuario = User::forceCreate([
            'email' => 'humo-'.uniqid().'@example.test',
            'nombre' => 'Usuario de humo',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);

        $usuario->roles()->attach($rol);

        return $usuario;
    }
}
