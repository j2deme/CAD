<?php

namespace Tests\Feature\Rutas;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Guardarraíl de la fase 3: los aliases de compatibilidad se retiraron y no
 * deben reaparecer sin una decisión explícita.
 */
class RutasRetiradasTest extends TestCase
{
    public function test_no_hay_nombres_legacy_registrados(): void
    {
        $encontrados = [];

        foreach (Route::getRoutes() as $route) {
            $nombre = $route->getName();

            if ($nombre !== null && str_starts_with($nombre, 'legacy.')) {
                $encontrados[] = $nombre;
            }
        }

        $encontrados = array_values(array_unique($encontrados));
        sort($encontrados);

        $this->assertSame(
            [],
            $encontrados,
            'Hay nombres legacy registrados: '.implode(', ', $encontrados)
        );
    }

    public function test_no_existe_ninguna_uri_retirada(): void
    {
        $retiradas = config('rutas-compatibilidad.uris', []);

        $this->assertNotEmpty($retiradas, 'El registro de URIs retiradas está vacío.');

        $actuales = [];

        foreach (Route::getRoutes() as $route) {
            $actuales[] = '/'.ltrim($route->uri(), '/');
        }

        $actuales = array_values(array_unique($actuales));
        $hallazgos = array_values(array_intersect(array_keys($retiradas), $actuales));

        $this->assertSame(
            [],
            $hallazgos,
            'Reaparecieron URIs retiradas: '.implode(', ', $hallazgos)
        );
    }

    public function test_las_uris_retiradas_ya_no_resuelven(): void
    {
        foreach (['/Cursos', '/CursosDisponibles', '/SolicitarCursos', '/MisSolicitudes', '/externa/datos', '/diplomados/oferta'] as $uri) {
            $this->get($uri)->assertNotFound();
        }
    }
}
