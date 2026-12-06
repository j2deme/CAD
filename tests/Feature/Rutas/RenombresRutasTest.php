<?php

namespace Tests\Feature\Rutas;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Lote 1 de la fase 1: nombres canónicos de usuarios.
 *
 * El renombre no cambia URIs ni métodos. Estas pruebas fijan el contrato para
 * que una futura limpieza no reintroduzca los nombres anteriores sin querer.
 */
class RenombresRutasTest extends TestCase
{
    public function test_los_nombres_canonicos_de_usuarios_conservan_su_uri_y_metodo(): void
    {
        $esperadas = [
            'usuarios.create' => ['GET', 'register'],
            'usuarios.store' => ['POST', 'register'],
            'usuarios.edit' => ['GET', 'usuario/editar/{id}'],
            'usuarios.update' => ['PUT', 'usuario/{usuario}'],
            'usuarios.activar' => ['PUT', 'usuario/{id}/Activar'],
            'usuarios.desactivar' => ['PUT', 'usuario/{id}/desactivar'],
            'usuarios.show' => ['GET', 'usuarios/datos/{id}'],
        ];

        foreach ($esperadas as $nombre => [$metodo, $uri]) {
            $this->assertTrue(Route::has($nombre), "Falta la ruta '{$nombre}'.");

            $ruta = Route::getRoutes()->getByName($nombre);

            $this->assertContains(
                $metodo,
                $ruta->methods(),
                "La ruta '{$nombre}' no responde al método {$metodo}."
            );

            $this->assertSame(
                $uri,
                $ruta->uri(),
                "La ruta '{$nombre}' cambió de URI; la fase 1 no debe tocar URLs."
            );
        }
    }

    public function test_los_nombres_anteriores_ya_no_estan_registrados(): void
    {
        foreach (array_keys(config('rutas-compatibilidad.renamed', [])) as $nombre) {
            $this->assertFalse(
                Route::has($nombre),
                "El nombre anterior '{$nombre}' sigue registrado."
            );
        }
    }

    public function test_el_mapa_de_renombres_apunta_a_rutas_existentes(): void
    {
        foreach (config('rutas-compatibilidad.renamed', []) as $anterior => $canonico) {
            $this->assertTrue(
                Route::has($canonico),
                "El renombre '{$anterior}' apunta a '{$canonico}', que no existe."
            );
        }
    }
}
