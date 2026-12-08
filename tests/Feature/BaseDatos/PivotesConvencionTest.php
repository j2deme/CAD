<?php

namespace Tests\Feature\BaseDatos;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Comprueba el renombre de las tablas pivote y su reversión en SQLite.
 *
 * Construye el esquema histórico de forma aislada para no depender del estado
 * final de las migraciones y poder ejecutar `up()` y `down()` varias veces.
 */
class PivotesConvencionTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->conexionOriginal = config('database.default');
        config([
            'database.connections.auditoria_pivotes' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'database.default' => 'auditoria_pivotes',
        ]);

        $this->assertSame('sqlite', DB::connection('auditoria_pivotes')->getDriverName());

        $this->crearEsquemaHistorico();
    }

    protected function tearDown(): void
    {
        DB::purge('auditoria_pivotes');
        config(['database.default' => $this->conexionOriginal]);

        parent::tearDown();
    }

    public function test_el_renombre_conserva_datos_e_indices(): void
    {
        $this->insertarDatos();

        $this->migracion()->up();

        $this->assertTrue(Schema::hasTable('curso_participante'));
        $this->assertTrue(Schema::hasTable('curso_instructor'));
        $this->assertFalse(Schema::hasTable('cursos_participantes'));
        $this->assertFalse(Schema::hasTable('cursos_instructores'));

        $this->assertSame(85, (int) DB::table('curso_participante')->value('calificacion'));
        $this->assertSame('TNM-169-01-2026/01', DB::table('curso_participante')->value('numero_registro'));
        $this->assertSame('TNM-169-01-2026/I-01', DB::table('curso_instructor')->value('numero_registro'));

        $this->assertIndice('curso_participante', 'curso_participante_curso_id_foreign');
        $this->assertIndice('curso_participante', 'curso_participante_participante_id_foreign');
        $this->assertIndice('curso_instructor', 'curso_instructor_curso_id_foreign');
        $this->assertIndice('curso_instructor', 'curso_instructor_instructor_id_foreign');
        $this->assertSinIndice('curso_participante', 'cursos_participantes_curso_id_foreign');
        $this->assertSinIndice('curso_instructor', 'cursos_instructores_instructor_id_foreign');
    }

    public function test_revertir_restaura_las_tablas_y_los_datos(): void
    {
        $this->insertarDatos();

        $migracion = $this->migracion();
        $migracion->up();
        $migracion->down();

        $this->assertTrue(Schema::hasTable('cursos_participantes'));
        $this->assertTrue(Schema::hasTable('cursos_instructores'));
        $this->assertFalse(Schema::hasTable('curso_participante'));
        $this->assertFalse(Schema::hasTable('curso_instructor'));

        $this->assertSame(85, (int) DB::table('cursos_participantes')->value('calificacion'));
        $this->assertSame('TNM-169-01-2026/01', DB::table('cursos_participantes')->value('numero_registro'));
        $this->assertSame('TNM-169-01-2026/I-01', DB::table('cursos_instructores')->value('numero_registro'));

        $this->assertIndice('cursos_participantes', 'cursos_participantes_curso_id_foreign');
        $this->assertIndice('cursos_instructores', 'cursos_instructores_instructor_id_foreign');
    }

    public function test_las_claves_foraneas_conservan_la_eliminacion_en_cascada(): void
    {
        $this->insertarDatos();

        $this->migracion()->up();

        DB::table('cursos')->where('id', 1)->delete();

        $this->assertSame(0, DB::table('curso_participante')->where('curso_id', 1)->count());
        $this->assertSame(0, DB::table('curso_instructor')->where('curso_id', 1)->count());
    }

    public function test_los_modelos_apuntan_a_las_tablas_nuevas(): void
    {
        $this->assertSame('curso_participante', (new \App\Models\CursoParticipante())->getTable());
        $this->assertSame('curso_instructor', (new \App\Models\CursoInstructor())->getTable());
        $this->assertSame('curso_participante', (new \App\Models\Curso())->cursos_participantes()->getRelated()->getTable());
        $this->assertSame('curso_instructor', (new \App\Models\Curso())->cursos_instructores()->getRelated()->getTable());
    }

    private function crearEsquemaHistorico(): void
    {
        Schema::create('cursos', function (Blueprint $table) {
            $table->id();
        });

        Schema::create('participantes', function (Blueprint $table) {
            $table->id();
        });

        Schema::create('instructores', function (Blueprint $table) {
            $table->id();
        });

        Schema::create('cursos_participantes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('curso_id');
            $table->unsignedBigInteger('participante_id');
            $table->integer('acreditado')->default(0);
            $table->integer('calificacion')->nullable();
            $table->string('numero_registro')->nullable();
            $table->timestamps();
            $table->index('curso_id', 'cursos_participantes_curso_id_foreign');
            $table->index('participante_id', 'cursos_participantes_participante_id_foreign');
            $table->foreign('curso_id')->references('id')->on('cursos')->cascadeOnDelete();
            $table->foreign('participante_id')->references('id')->on('participantes')->cascadeOnDelete();
        });

        Schema::create('cursos_instructores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('curso_id');
            $table->unsignedBigInteger('instructor_id');
            $table->string('numero_registro')->nullable();
            $table->timestamps();
            $table->index('curso_id', 'cursos_instructores_curso_id_foreign');
            $table->index('instructor_id', 'cursos_instructores_instructor_id_foreign');
            $table->foreign('curso_id')->references('id')->on('cursos')->cascadeOnDelete();
            $table->foreign('instructor_id')->references('id')->on('instructores')->cascadeOnDelete();
        });
    }

    private function insertarDatos(): void
    {
        DB::table('cursos')->insert(['id' => 1]);
        DB::table('participantes')->insert(['id' => 1]);
        DB::table('instructores')->insert(['id' => 1]);

        DB::table('cursos_participantes')->insert([
            'id' => 1,
            'curso_id' => 1,
            'participante_id' => 1,
            'acreditado' => 2,
            'calificacion' => 85,
            'numero_registro' => 'TNM-169-01-2026/01',
        ]);

        DB::table('cursos_instructores')->insert([
            'id' => 1,
            'curso_id' => 1,
            'instructor_id' => 1,
            'numero_registro' => 'TNM-169-01-2026/I-01',
        ]);
    }

    private function migracion(): object
    {
        return require base_path('database/migrations/2026_12_08_000100_rename_pivot_tables_to_laravel_convention.php');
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
