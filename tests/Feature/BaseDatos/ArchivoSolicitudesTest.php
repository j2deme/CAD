<?php

namespace Tests\Feature\BaseDatos;

use App\Models\Departamento;
use App\Models\SolicitudCurso;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Guardarraíl del archivo lógico de solicitudes de curso.
 *
 * Las negadas se conservan con `deleted_at`; las pendientes se eliminan
 * físicamente y las aceptadas no se pueden retirar.
 */
class ArchivoSolicitudesTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_tabla_de_solicitudes_tiene_deleted_at(): void
    {
        $this->assertTrue(Schema::hasColumn('solicitudes_curso', 'deleted_at'));
    }

    public function test_archivar_una_negada_conserva_datos_y_la_oculta_de_consultas_activas(): void
    {
        $solicitud = $this->crearSolicitud(estatus: 1, nombre: 'Solicitud negada');

        $solicitud->delete();

        $this->assertSoftDeleted('solicitudes_curso', ['id' => $solicitud->id]);

        $registro = DB::table('solicitudes_curso')->where('id', $solicitud->id)->first();
        $this->assertNotNull($registro);
        $this->assertSame('Solicitud negada', $registro->nombre);
        $this->assertSame(1, (int) $registro->estatus);
        $this->assertNotNull($registro->deleted_at);

        $this->assertFalse(SolicitudCurso::whereKey($solicitud->id)->exists());
        $this->assertNotNull(SolicitudCurso::withTrashed()->find($solicitud->id));
    }

    public function test_eliminar_una_pendiente_no_conserva_registro_archivado(): void
    {
        $solicitud = $this->crearSolicitud(estatus: 0);

        $solicitud->forceDelete();

        $this->assertDatabaseMissing('solicitudes_curso', ['id' => $solicitud->id]);
        $this->assertNull(SolicitudCurso::withTrashed()->find($solicitud->id));
    }

    public function test_migracion_del_detalle_de_origen_otro_es_reversible(): void
    {
        $solicitud = $this->crearSolicitud(estatus: 0);
        $solicitud->origen_otro = null;
        $solicitud->save();

        $migracion = require database_path('migrations/2026_12_18_000200_add_origen_otro_to_solicitudes_curso.php');
        $migracion->down();

        $this->assertFalse(Schema::hasColumn('solicitudes_curso', 'origen_otro'));
        $this->assertDatabaseHas('solicitudes_curso', ['id' => $solicitud->id]);

        $migracion->up();

        $this->assertTrue(Schema::hasColumn('solicitudes_curso', 'origen_otro'));
        $this->assertDatabaseHas('solicitudes_curso', ['id' => $solicitud->id, 'origen_otro' => null]);
    }

    public function test_revertir_la_migracion_retira_deleted_at_sin_perder_solicitudes(): void
    {
        $solicitud = $this->crearSolicitud(estatus: 0);

        $migracion = require database_path('migrations/2026_12_18_000000_add_soft_deletes_to_solicitudes_curso.php');
        $migracion->down();

        $this->assertFalse(Schema::hasColumn('solicitudes_curso', 'deleted_at'));
        $this->assertDatabaseHas('solicitudes_curso', ['id' => $solicitud->id]);

        $migracion->up();

        $this->assertTrue(Schema::hasColumn('solicitudes_curso', 'deleted_at'));
        $this->assertDatabaseHas('solicitudes_curso', ['id' => $solicitud->id]);
    }

    private function crearSolicitud(int $estatus, string $nombre = 'Solicitud de prueba'): SolicitudCurso
    {
        $usuario = User::factory()->create();
        $departamento = Departamento::firstOrCreate(['nombre' => 'Ciencias Basicas']);

        $solicitud = SolicitudCurso::create([
            'user_id' => $usuario->id,
            'departamento_id' => $departamento->id,
            'nombre' => $nombre,
            'prioridad' => 'Alta',
            'objetivo' => 'Validar archivo lógico',
            'instructor_propuesto' => 'Instructor de prueba',
            'contacto_propuesto' => 'prueba@example.test',
            'num_participantes' => 10,
            'origen' => 'Interno',
            'requerimientos' => 'Ninguno',
        ]);
        $solicitud->estatus = $estatus;
        $solicitud->save();

        return $solicitud;
    }
}
