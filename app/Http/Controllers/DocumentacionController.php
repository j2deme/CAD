<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DocumentacionController extends Controller
{
    public function index(): View
    {
        $documentacion = config('operational-documentation');
        $procesos = $documentacion['processes'];

        foreach ($procesos as &$proceso) {
            $proceso['escenarios'] = [];
            foreach ($proceso['features'] as $archivo) {
                $proceso['escenarios'] = array_merge(
                    $proceso['escenarios'],
                    $this->escenarios($archivo)
                );
            }
        }
        unset($proceso);

        return view('documentacion.index', [
            'alcance' => $documentacion['scope'],
            'actores' => $documentacion['actors'],
            'navegacion' => $documentacion['navigation'],
            'procesos' => $procesos,
            'bddPrevios' => $this->bddPrevios(),
        ]);
    }

    /**
     * Escenarios BDD fuera de los archivos que describen el comportamiento actual.
     * Se muestran para contrastarlos, no como comportamiento ya verificado.
     */
    private function bddPrevios(): array
    {
        $especificaciones = [];
        foreach (glob(base_path('features/*.feature')) ?: [] as $ruta) {
            $lineas = file($ruta, FILE_IGNORE_NEW_LINES);
            $feature = null;
            $escenarios = [];

            foreach ($lineas as $linea) {
                $linea = trim($linea);
                if (preg_match('/^(?:Feature|Característica):\\s*(.+)$/u', $linea, $coincidencias)) {
                    $feature = $coincidencias[1];
                } elseif (preg_match('/^(?:Scenario|Scenario Outline|Escenario):\\s*(.+)$/u', $linea, $coincidencias)) {
                    $escenarios[] = $coincidencias[1];
                }
            }

            if ($feature !== null) {
                $especificaciones[] = ['titulo' => $feature, 'escenarios' => $escenarios];
            }
        }

        return $especificaciones;
    }

    /**
     * Renderiza solo títulos y pasos BDD; nunca expone comentarios ni rutas de archivo.
     */
    private function escenarios(string $archivo): array
    {
        $ruta = base_path('features/actual/'.$archivo);
        if (!is_readable($ruta)) {
            return [];
        }

        $escenarios = [];
        foreach (file($ruta, FILE_IGNORE_NEW_LINES) as $linea) {
            $linea = trim($linea);
            if (preg_match('/^Escenario:\s*(.+)$/u', $linea, $coincidencias)) {
                $escenarios[] = ['titulo' => $coincidencias[1], 'pasos' => []];
            } elseif ($escenarios && preg_match('/^(Dado que|Dado|Dada|Dados|Dadas|Y|Cuando|Entonces|Pero)\s+.+$/u', $linea)) {
                $escenarios[array_key_last($escenarios)]['pasos'][] = $linea;
            }
        }

        return $escenarios;
    }
}
