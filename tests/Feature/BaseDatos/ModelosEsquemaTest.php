<?php

namespace Tests\Feature\BaseDatos;

use App\Models\CalificacionModulo;
use App\Models\CursoInstructor;
use App\Models\DatoGeneral;
use App\Models\Encuesta;
use App\Models\HistorialUsuario;
use App\Models\Participante;
use App\Models\Periodo;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Guardarraíl: los atributos asignables de cada modelo deben existir en la base.
 *
 * Evita que un renombre de columna deje $fillable apuntando a nombres antiguos
 * y que un modelo declare columnas que nunca se crearon.
 */
class ModelosEsquemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_modelo_apunta_a_una_tabla_real_con_columnas_asignables_existentes(): void
    {
        $problemas = [];

        foreach (glob(app_path('Models/*.php')) as $archivo) {
            $clase = 'App\\Models\\'.basename($archivo, '.php');

            if (! class_exists($clase)) {
                $problemas[] = "{$clase}: la clase no se puede cargar";
                continue;
            }

            $modelo = new $clase();
            $tabla = $modelo->getTable();

            if (! Schema::hasTable($tabla)) {
                $problemas[] = "{$clase}: la tabla {$tabla} no existe";
                continue;
            }

            $columnas = Schema::getColumnListing($tabla);
            $faltantes = array_values(array_diff($modelo->getFillable(), $columnas));

            if ($faltantes !== []) {
                $problemas[] = "{$clase}: columnas asignables inexistentes en {$tabla}: ".implode(', ', $faltantes);
            }
        }

        $this->assertSame([], $problemas, implode("\n", $problemas));
    }

    public function test_los_modelos_renombrados_conservan_su_tabla_fisica(): void
    {
        $esperadas = [
            CalificacionModulo::class => 'calificacion_modulos',
            DatoGeneral::class => 'datos_generales',
            Encuesta::class => 'encuestas',
            HistorialUsuario::class => 'historial_usuarios',
            UserRole::class => 'user_roles',
            Periodo::class => 'periodos',
        ];

        foreach ($esperadas as $clase => $tabla) {
            $this->assertSame($tabla, (new $clase())->getTable(), $clase);
        }
    }

    public function test_los_modelos_no_declaran_columnas_que_la_base_no_tiene(): void
    {
        $participante = new Participante();
        $this->assertNotContains('titulo', $participante->getFillable());
        $this->assertNotContains('nivelestudios', $participante->getFillable());

        $cursoInstructor = new CursoInstructor();
        $this->assertNotContains('ficha_tecnica', $cursoInstructor->getFillable());
    }
}
