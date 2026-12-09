<?php

namespace Tests\Feature\Rutas;

use Illuminate\Support\Facades\Route;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;

/**
 * Escaneo estático de referencias literales a rutas.
 *
 * Detecta llamadas del tipo route('nombre'), routeIs('patron.*'),
 * redirect()->route('nombre') y Redirect::route('nombre') que apunten a
 * rutas inexistentes. No intenta resolver nombres construidos con variables.
 */
class ReferenciasRutasTest extends TestCase
{
    public function test_las_referencias_literales_apuntan_a_rutas_existentes(): void
    {
        $nombres = collect(Route::getRoutes())
            ->map(fn ($route) => $route->getName())
            ->filter()
            ->values()
            ->all();

        $faltantes = [];

        foreach ($this->archivos() as $archivo) {
            foreach ($this->referencias($archivo) as $referencia) {
                if (! $this->existe($referencia, $nombres)) {
                    $faltantes[] = $referencia.' → '.$this->rutaRelativa($archivo);
                }
            }
        }

        $faltantes = array_values(array_unique($faltantes));

        $this->assertSame(
            [],
            $faltantes,
            "Hay referencias a rutas inexistentes:\n".implode("\n", $faltantes)
        );
    }

    public function test_las_referencias_internas_no_usan_nombres_renombrados(): void
    {
        $renombrados = config('rutas-compatibilidad.renamed', []);
        $canonicos = array_values($renombrados);
        $hallazgos = [];

        foreach ($this->archivos() as $archivo) {
            foreach ($this->referencias($archivo) as $referencia) {
                if (in_array($referencia, $canonicos, true)) {
                    continue;
                }

                foreach (array_keys($renombrados) as $nombre) {
                    if ($referencia === $nombre || str_starts_with($referencia, $nombre.'.')) {
                        $hallazgos[] = $referencia.' → '.$this->rutaRelativa($archivo);
                    }
                }
            }
        }

        $hallazgos = array_values(array_unique($hallazgos));

        $this->assertSame(
            [],
            $hallazgos,
            "El código interno todavía usa nombres renombrados:\n".implode("\n", $hallazgos)
        );
    }

    private function archivos(): array
    {
        $archivos = [];
        $directorios = [
            app_path(),
            base_path('routes'),
            resource_path('views'),
            base_path('tests'),
        ];

        foreach ($directorios as $directorio) {
            if (! is_dir($directorio)) {
                continue;
            }

            $iterador = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($directorio, \FilesystemIterator::SKIP_DOTS)
            );

            /** @var SplFileInfo $archivo */
            foreach ($iterador as $archivo) {
                if ($archivo->isFile() && str_ends_with($archivo->getFilename(), '.php')) {
                    $archivos[] = $archivo->getPathname();
                }
            }
        }

        sort($archivos);

        return $archivos;
    }

    private function referencias(string $archivo): array
    {
        $referencias = [];
        $patrones = [
            // route('nombre') sin ->route() de otros objetos.
            '/(?<![\w>])route\s*\(\s*([\'"])([^\'"]+)\1/',
            // redirect()->route('nombre').
            '/redirect\(\)\s*->\s*route\s*\(\s*([\'"])([^\'"]+)\1/',
            // Redirect::route('nombre').
            '/Redirect::route\s*\(\s*([\'"])([^\'"]+)\1/',
            // routeIs('patron') y request()->routeIs('patron').
            '/routeIs\s*\(\s*([\'"])([^\'"]+)\1/',
            // to_route('nombre').
            '/(?<![\w>])to_route\s*\(\s*([\'"])([^\'"]+)\1/',
        ];

        foreach (file($archivo) ?: [] as $linea) {
            $limpia = ltrim($linea);

            if ($limpia === '' || $this->esComentario($limpia)) {
                continue;
            }

            foreach ($patrones as $patron) {
                preg_match_all($patron, $linea, $coincidencias);

                foreach ($coincidencias[2] as $nombre) {
                    $referencias[] = trim($nombre);
                }
            }
        }

        return $referencias;
    }

    private function esComentario(string $linea): bool
    {
        foreach (['//', '*', '/*', '{{--', '#'] as $inicio) {
            if (str_starts_with($linea, $inicio)) {
                return true;
            }
        }

        return false;
    }

    private function existe(string $nombre, array $nombres): bool
    {
        if (! str_contains($nombre, '*')) {
            return in_array($nombre, $nombres, true);
        }

        $patron = '/^'.str_replace('\*', '.*', preg_quote($nombre, '/')).'$/';

        foreach ($nombres as $candidato) {
            if (preg_match($patron, $candidato)) {
                return true;
            }
        }

        return false;
    }

    private function rutaRelativa(string $archivo): string
    {
        return str_replace(base_path().DIRECTORY_SEPARATOR, '', $archivo);
    }
}
