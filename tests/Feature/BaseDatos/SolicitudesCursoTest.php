<?php

namespace Tests\Feature\BaseDatos;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Comprueba el renombre de `dncs` a `solicitudes_curso` y su reversión en SQLite.
 *
 * Construye el esquema histórico de forma aislada para ejecutar `up()` y
 * `down()` sin depender del estado final de las migraciones.
 */
class SolicitudesCursoTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->conexionOriginal = config('database.default');
        config([
            'database.connections.auditoria_solicitudes' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'database.default' => 'auditoria_solicitudes',
        ]);

        $this->assertSame('sqlite', DB::connection('auditoria_solicitudes')->getDriverName());

        $this->crearEsquemaHistorico();
    }

    protected function tearDown(): void
    {
        DB::purge('auditoria_solicitudes');
        config(['database.default' => $this->conexionOriginal]);

        parent::tearDown();
    }

    public function test_el_renombre_conserva_datos_e_indices(): void
    {
        $this->insertarDatos();

        $this->migracion()->up();

        $this->assertTrue(Schema::hasTable('solicitudes_curso'));
        $this->assertFalse(Schema::hasTable('dncs'));

        $solicitud = DB::table('solicitudes_curso')->first();
        $this->assertSame('Curso de prueba', $solicitud->nombre);
        $this->assertSame('Alta', $solicitud->prioridad);
        $this->assertSame(1, (int) $solicitud->estatus);

        $this->assertIndice('solicitudes_curso', 'solicitudes_curso_user_id_foreign');
        $this->assertIndice('solicitudes_curso', 'solicitudes_curso_departamento_id_foreign');
        $this->assertSinIndice('solicitudes_curso', 'dncs_user_id_foreign');
        $this->assertSinIndice('solicitudes_curso', 'dncs_departamento_id_foreign');
    }

    public function test_revertir_restaura_la_tabla_y_los_datos(): void
    {
        $this->insertarDatos();

        $migracion = $this->migracion();
        $migracion->up();
        $migracion->down();

        $this->assertTrue(Schema::hasTable('dncs'));
        $this->assertFalse(Schema::hasTable('solicitudes_curso'));

        $solicitud = DB::table('dncs')->first();
        $this->assertSame('Curso de prueba', $solicitud->nombre);
        $this->assertSame(1, (int) $solicitud->estatus);

        $this->assertIndice('dncs', 'dncs_user_id_foreign');
        $this->assertIndice('dncs', 'dncs_departamento_id_foreign');
    }

    public function test_las_claves_foraneas_conservan_la_eliminacion_en_cascada(): void
    {
        $this->insertarDatos();

        $this->migracion()->up();

        DB::table('users')->where('id', 1)->delete();

        $this->assertSame(0, DB::table('solicitudes_curso')->where('user_id', 1)->count());
    }

    public function test_el_modelo_apunta_a_la_tabla_nueva(): void
    {
        $this->assertSame('solicitudes_curso', (new \App\Models\SolicitudCurso())->getTable());
    }

    private function crearEsquemaHistorico(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
        });

        Schema::create('departamentos', function (Blueprint $table) {
            $table->id();
        });

        Schema::create('dncs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('departamento_id');
            $table->string('nombre');
            $table->string('prioridad');
            $table->string('objetivo');
            $table->string('instructor_propuesto');
            $table->string('contacto_propuesto');
            $table->integer('num_participantes');
            $table->text('origen');
            $table->text('requerimientos');
            $table->integer('estatus')->default(0);
            $table->timestamps();
            $table->index('user_id', 'dncs_user_id_foreign');
            $table->index('departamento_id', 'dncs_departamento_id_foreign');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('departamento_id')->references('id')->on('departamentos')->cascadeOnDelete();
        });
    }

    private function insertarDatos(): void
    {
        DB::table('users')->insert(['id' => 1]);
        DB::table('departamentos')->insert(['id' => 1]);

        DB::table('dncs')->insert([
            'id' => 1,
            'user_id' => 1,
            'departamento_id' => 1,
            'nombre' => 'Curso de prueba',
            'prioridad' => 'Alta',
            'objetivo' => 'Validar el renombre',
            'instructor_propuesto' => 'Instructor de prueba',
            'contacto_propuesto' => 'prueba@example.test',
            'num_participantes' => 10,
            'origen' => 'Interno',
            'requerimientos' => 'Ninguno',
            'estatus' => 1,
        ]);
    }

    private function migracion(): object
    {
        return require base_path('database/migrations/2026_12_08_000300_rename_dncs_to_solicitudes_curso.php');
    }

    private function assertIndice(string $tabla, string $indice): void
    {
        $existe = DB::connection()->selectOne(
            "select name from sqlite_master where type = 'index' and tbl_name = ? and name = ?",
            [$tabla, $indice]
        );

        $this->assertNotNull($existe, "Falta el índice {$indice} en {$tabla}");
    }

    private function assertSinIndice(string $tabla, string $indice): void
    {
        $existe = DB::connection()->selectOne(
            "select name from sqlite_master where type = 'index' and tbl_name = ? and name = ?",
            [$tabla, $indice]
        );

        $this->assertNull($existe, "El índice {$indice} sigue presente en {$tabla}");
    }
}
