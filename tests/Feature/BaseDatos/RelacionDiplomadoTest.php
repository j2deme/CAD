<?php

namespace Tests\Feature\BaseDatos;

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Comprueba el renombre de las solicitudes de diplomado, la limpieza de las
 * columnas heredadas y la unicidad por diplomado + persona en SQLite.
 *
 * Construye el esquema histórico de forma aislada para ejecutar `up()` y
 * `down()` sin depender del estado final de las migraciones.
 */
class RelacionDiplomadoTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->conexionOriginal = config('database.default');
        config([
            'database.connections.auditoria_diplomado' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'database.default' => 'auditoria_diplomado',
        ]);

        $this->assertSame('sqlite', DB::connection('auditoria_diplomado')->getDriverName());

        $this->crearEsquemaHistorico();
    }

    protected function tearDown(): void
    {
        DB::purge('auditoria_diplomado');
        config(['database.default' => $this->conexionOriginal]);

        parent::tearDown();
    }

    public function test_el_renombre_conserva_datos_y_elimina_columnas_heredadas(): void
    {
        $this->insertarDatos();

        $this->migrarTodo();

        $this->assertTrue(Schema::hasTable('diplomado_participante'));
        $this->assertTrue(Schema::hasTable('diplomado_instructor'));
        $this->assertFalse(Schema::hasTable('solicitud_docentes'));
        $this->assertFalse(Schema::hasTable('solicitud_instructores'));

        $participante = DB::table('diplomado_participante')->first();
        $instructor = DB::table('diplomado_instructor')->first();

        $this->assertSame(2, (int) $participante->estatus);
        $this->assertSame('TNM-169-01-2026/01', $participante->numero_registro);
        $this->assertSame('cartas/compromiso/demo.pdf', $participante->carta_compromiso);
        $this->assertSame('Comentario de participante', $participante->comentario_revision);

        $this->assertSame(2, (int) $instructor->estatus);
        $this->assertSame('TNM-169-01-2026/I-01', $instructor->numero_registro);
        $this->assertSame('cartas/terminacion/demo.pdf', $instructor->carta_terminacion);
        $this->assertSame('Comentario de instructor', $instructor->comentario_revision);

        foreach (['diplomado_participante', 'diplomado_instructor'] as $tabla) {
            $this->assertFalse(Schema::hasColumn($tabla, 'status'), $tabla);
            $this->assertFalse(Schema::hasColumn($tabla, 'user_id'), $tabla);
            $this->assertFalse(Schema::hasColumn($tabla, 'curso_id'), $tabla);
            $this->assertFalse(Schema::hasColumn($tabla, 'comentarios'), $tabla);
            $this->assertTrue(Schema::hasColumn($tabla, 'comentario_revision'), $tabla);
        }
    }

    public function test_los_indices_unicos_por_diplomado_y_persona_existen(): void
    {
        $this->insertarDatos();

        $this->migrarTodo();

        $this->assertIndice(
            'diplomado_participante',
            'diplomado_participante_diplomado_id_participante_id_unique'
        );
        $this->assertIndice(
            'diplomado_instructor',
            'diplomado_instructor_diplomado_id_instructor_id_unique'
        );
    }

    public function test_no_se_repite_una_persona_en_el_mismo_diplomado(): void
    {
        $this->insertarDatos();

        $this->migrarTodo();

        $this->expectException(QueryException::class);

        DB::table('diplomado_participante')->insert([
            'diplomado_id' => 1,
            'participante_id' => 1,
            'estatus' => 0,
        ]);
    }

    public function test_la_misma_persona_puede_estar_en_diplomados_distintos(): void
    {
        DB::table('diplomados')->insert(['id' => 2]);

        $this->insertarDatos();

        $this->migrarTodo();

        DB::table('diplomado_participante')->insert([
            'diplomado_id' => 2,
            'participante_id' => 1,
            'estatus' => 0,
        ]);

        $this->assertSame(2, DB::table('diplomado_participante')->where('participante_id', 1)->count());
    }

    public function test_revertir_restaura_tablas_columnas_y_datos(): void
    {
        $this->insertarDatos();

        $this->migrarTodo();
        $this->revertirTodo();

        $this->assertTrue(Schema::hasTable('solicitud_docentes'));
        $this->assertTrue(Schema::hasTable('solicitud_instructores'));
        $this->assertFalse(Schema::hasTable('diplomado_participante'));
        $this->assertFalse(Schema::hasTable('diplomado_instructor'));

        foreach (['solicitud_docentes', 'solicitud_instructores'] as $tabla) {
            $this->assertTrue(Schema::hasColumn($tabla, 'status'), $tabla);
            $this->assertTrue(Schema::hasColumn($tabla, 'user_id'), $tabla);
            $this->assertTrue(Schema::hasColumn($tabla, 'curso_id'), $tabla);
            $this->assertTrue(Schema::hasColumn($tabla, 'comentarios'), $tabla);
            $this->assertFalse(Schema::hasColumn($tabla, 'comentario_revision'), $tabla);
        }

        $this->assertSame('Comentario de participante', DB::table('solicitud_docentes')->value('comentarios'));
        $this->assertSame('Comentario de instructor', DB::table('solicitud_instructores')->value('comentarios'));
    }

    public function test_los_modelos_apuntan_a_las_tablas_nuevas(): void
    {
        $this->assertSame('diplomado_participante', (new \App\Models\DiplomadoParticipante())->getTable());
        $this->assertSame('diplomado_instructor', (new \App\Models\DiplomadoInstructor())->getTable());
        $this->assertSame('diplomado_participante', (new \App\Models\Diplomado())->solicitudesParticipantes()->getRelated()->getTable());
        $this->assertSame('diplomado_instructor', (new \App\Models\Diplomado())->solicitudesInstructores()->getRelated()->getTable());
    }

    private function crearEsquemaHistorico(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
        });

        Schema::create('cursos', function (Blueprint $table) {
            $table->id();
        });

        Schema::create('diplomados', function (Blueprint $table) {
            $table->id();
        });

        Schema::create('participantes', function (Blueprint $table) {
            $table->id();
        });

        Schema::create('instructores', function (Blueprint $table) {
            $table->id();
        });

        Schema::create('solicitud_docentes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('diplomado_id')->nullable();
            $table->unsignedBigInteger('participante_id')->nullable();
            $table->unsignedTinyInteger('estatus')->default(0);
            $table->string('carta_compromiso')->nullable();
            $table->string('numero_registro')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('curso_id')->nullable();
            $table->string('status')->nullable();
            $table->text('comentarios')->nullable();
            $table->timestamps();

            $table->index('diplomado_id', 'solicitud_docentes_diplomado_id_foreign');
            $table->index('participante_id', 'solicitud_docentes_participante_id_foreign');
            $table->index('user_id', 'solicitud_docentes_user_id_foreign');
            $table->index('curso_id', 'solicitud_docentes_curso_id_foreign');
            $table->foreign('diplomado_id')->references('id')->on('diplomados')->nullOnDelete();
            $table->foreign('participante_id')->references('id')->on('participantes')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('curso_id')->references('id')->on('cursos')->nullOnDelete();
        });

        Schema::create('solicitud_instructores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('diplomado_id')->nullable();
            $table->unsignedBigInteger('instructor_id')->nullable();
            $table->unsignedTinyInteger('estatus')->default(0);
            $table->string('carta_terminacion')->nullable();
            $table->string('numero_registro')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('curso_id')->nullable();
            $table->string('status')->nullable();
            $table->text('comentarios')->nullable();
            $table->timestamps();

            $table->index('diplomado_id', 'solicitud_instructores_diplomado_id_foreign');
            $table->index('instructor_id', 'solicitud_instructores_instructor_id_foreign');
            $table->index('user_id', 'solicitud_instructores_user_id_foreign');
            $table->index('curso_id', 'solicitud_instructores_curso_id_foreign');
            $table->foreign('diplomado_id')->references('id')->on('diplomados')->nullOnDelete();
            $table->foreign('instructor_id')->references('id')->on('instructores')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('curso_id')->references('id')->on('cursos')->nullOnDelete();
        });
    }

    private function insertarDatos(): void
    {
        DB::table('users')->insert(['id' => 1]);
        DB::table('cursos')->insert(['id' => 1]);
        DB::table('diplomados')->insert(['id' => 1]);
        DB::table('participantes')->insert(['id' => 1]);
        DB::table('instructores')->insert(['id' => 1]);

        DB::table('solicitud_docentes')->insert([
            'id' => 1,
            'diplomado_id' => 1,
            'participante_id' => 1,
            'estatus' => 2,
            'carta_compromiso' => 'cartas/compromiso/demo.pdf',
            'numero_registro' => 'TNM-169-01-2026/01',
            'user_id' => 1,
            'curso_id' => 1,
            'status' => 'Aprobada - DEMO',
            'comentarios' => 'Comentario de participante',
        ]);

        DB::table('solicitud_instructores')->insert([
            'id' => 1,
            'diplomado_id' => 1,
            'instructor_id' => 1,
            'estatus' => 2,
            'carta_terminacion' => 'cartas/terminacion/demo.pdf',
            'numero_registro' => 'TNM-169-01-2026/I-01',
            'user_id' => 1,
            'curso_id' => 1,
            'status' => 'Aprobada - DEMO',
            'comentarios' => 'Comentario de instructor',
        ]);
    }

    private function migrarTodo(): void
    {
        $this->migracion('2026_12_08_000400_rename_solicitud_tables_to_diplomado_convention.php')->up();
        $this->migracion('2026_12_08_000500_add_unique_pairs_to_diplomado_tables.php')->up();
        $this->migracion('2026_12_08_000600_drop_legacy_columns_from_diplomado_tables.php')->up();
    }

    private function revertirTodo(): void
    {
        $this->migracion('2026_12_08_000600_drop_legacy_columns_from_diplomado_tables.php')->down();
        $this->migracion('2026_12_08_000500_add_unique_pairs_to_diplomado_tables.php')->down();
        $this->migracion('2026_12_08_000400_rename_solicitud_tables_to_diplomado_convention.php')->down();
    }

    private function migracion(string $archivo): object
    {
        return require base_path('database/migrations/'.$archivo);
    }

    private function assertIndice(string $tabla, string $indice): void
    {
        $existe = DB::connection()->selectOne(
            "select name from sqlite_master where type = 'index' and tbl_name = ? and name = ?",
            [$tabla, $indice]
        );

        $this->assertNotNull($existe, "Falta el índice {$indice} en {$tabla}");
    }
}
