<?php

namespace Tests\Feature\BaseDatos;

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

/**
 * Comprueba que las solicitudes de diplomado exigen diplomado y persona:
 * `RESTRICT` al borrar el diplomado, `CASCADE` al borrar la persona y un
 * índice único que ya no puede eludirse con NULL.
 */
class RelacionDiplomadoIntegridadTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->conexionOriginal = config('database.default');
        config([
            'database.connections.auditoria_integridad' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'database.default' => 'auditoria_integridad',
        ]);

        $this->assertSame('sqlite', DB::connection('auditoria_integridad')->getDriverName());

        $this->crearEsquemaFinal();
    }

    protected function tearDown(): void
    {
        DB::purge('auditoria_integridad');
        config(['database.default' => $this->conexionOriginal]);

        parent::tearDown();
    }

    public function test_las_columnas_quedan_obligatorias_y_conservan_datos(): void
    {
        $this->insertarDatos();

        $this->migracion()->up();

        $this->assertColumnaObligatoria('diplomado_participante', 'diplomado_id');
        $this->assertColumnaObligatoria('diplomado_participante', 'participante_id');
        $this->assertColumnaObligatoria('diplomado_instructor', 'diplomado_id');
        $this->assertColumnaObligatoria('diplomado_instructor', 'instructor_id');

        $this->assertSame('RESTRICT', $this->reglaBorrado('diplomado_participante', 'diplomado_id'));
        $this->assertSame('CASCADE', $this->reglaBorrado('diplomado_participante', 'participante_id'));
        $this->assertSame('RESTRICT', $this->reglaBorrado('diplomado_instructor', 'diplomado_id'));
        $this->assertSame('CASCADE', $this->reglaBorrado('diplomado_instructor', 'instructor_id'));

        $this->assertSame(2, (int) DB::table('diplomado_participante')->value('estatus'));
        $this->assertSame('TNM-169-01-2026/01', DB::table('diplomado_participante')->value('numero_registro'));
        $this->assertSame('Comentario de participante', DB::table('diplomado_participante')->value('comentario_revision'));
    }

    public function test_no_se_puede_guardar_una_solicitud_sin_diplomado_ni_persona(): void
    {
        $this->migracion()->up();

        $this->expectException(QueryException::class);

        DB::table('diplomado_participante')->insert([
            'diplomado_id' => null,
            'participante_id' => null,
            'estatus' => 0,
        ]);
    }

    public function test_borrar_un_diplomado_con_solicitudes_se_bloquea(): void
    {
        $this->insertarDatos();

        $this->migracion()->up();

        try {
            DB::table('diplomados')->where('id', 1)->delete();
            $this->fail('Se esperaba que la base de datos rechazara el borrado.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('FOREIGN KEY', strtoupper($e->getMessage()));
        }

        $this->assertSame(1, DB::table('diplomados')->where('id', 1)->count());
        $this->assertSame(1, DB::table('diplomado_participante')->count());
        $this->assertSame(1, DB::table('diplomado_instructor')->count());
    }

    public function test_borrar_una_persona_elimina_sus_solicitudes(): void
    {
        $this->insertarDatos();

        $this->migracion()->up();

        DB::table('participantes')->where('id', 1)->delete();
        DB::table('instructores')->where('id', 1)->delete();

        $this->assertSame(0, DB::table('diplomado_participante')->count());
        $this->assertSame(0, DB::table('diplomado_instructor')->count());
    }

    public function test_el_indice_unico_sigue_vigente(): void
    {
        $this->insertarDatos();

        $this->migracion()->up();

        $this->expectException(QueryException::class);

        DB::table('diplomado_participante')->insert([
            'diplomado_id' => 1,
            'participante_id' => 1,
            'estatus' => 0,
        ]);
    }

    public function test_la_migracion_aborta_si_hay_filas_huerfanas(): void
    {
        DB::table('diplomados')->insert(['id' => 1]);
        DB::table('diplomado_participante')->insert([
            'diplomado_id' => null,
            'participante_id' => null,
            'estatus' => 0,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('sin diplomado o sin participante_id');

        $this->migracion()->up();
    }

    public function test_revertir_restaura_nulabilidad_y_set_null(): void
    {
        $this->insertarDatos();

        $migracion = $this->migracion();
        $migracion->up();
        $migracion->down();

        $this->assertColumnaOpcional('diplomado_participante', 'diplomado_id');
        $this->assertColumnaOpcional('diplomado_participante', 'participante_id');
        $this->assertColumnaOpcional('diplomado_instructor', 'diplomado_id');
        $this->assertColumnaOpcional('diplomado_instructor', 'instructor_id');

        $this->assertSame('SET NULL', $this->reglaBorrado('diplomado_participante', 'diplomado_id'));
        $this->assertSame('SET NULL', $this->reglaBorrado('diplomado_participante', 'participante_id'));
        $this->assertSame('SET NULL', $this->reglaBorrado('diplomado_instructor', 'diplomado_id'));
        $this->assertSame('SET NULL', $this->reglaBorrado('diplomado_instructor', 'instructor_id'));

        DB::table('diplomado_participante')->insert([
            'diplomado_id' => null,
            'participante_id' => null,
            'estatus' => 0,
        ]);

        $this->assertSame(2, DB::table('diplomado_participante')->count());
    }

    private function crearEsquemaFinal(): void
    {
        Schema::create('diplomados', function (Blueprint $table) {
            $table->id();
        });

        Schema::create('participantes', function (Blueprint $table) {
            $table->id();
        });

        Schema::create('instructores', function (Blueprint $table) {
            $table->id();
        });

        Schema::create('diplomado_participante', function (Blueprint $table) {
            $table->id();
            $table->foreignId('diplomado_id')->nullable()->constrained('diplomados')->nullOnDelete();
            $table->foreignId('participante_id')->nullable()->constrained('participantes')->nullOnDelete();
            $table->unsignedTinyInteger('estatus')->default(0);
            $table->string('carta_compromiso')->nullable();
            $table->string('numero_registro')->nullable();
            $table->text('comentario_revision')->nullable();
            $table->timestamps();

            $table->unique(
                ['diplomado_id', 'participante_id'],
                'diplomado_participante_diplomado_id_participante_id_unique'
            );
        });

        Schema::create('diplomado_instructor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('diplomado_id')->nullable()->constrained('diplomados')->nullOnDelete();
            $table->foreignId('instructor_id')->nullable()->constrained('instructores')->nullOnDelete();
            $table->unsignedTinyInteger('estatus')->default(0);
            $table->string('carta_terminacion')->nullable();
            $table->string('numero_registro')->nullable();
            $table->text('comentario_revision')->nullable();
            $table->timestamps();

            $table->unique(
                ['diplomado_id', 'instructor_id'],
                'diplomado_instructor_diplomado_id_instructor_id_unique'
            );
        });
    }

    private function insertarDatos(): void
    {
        DB::table('diplomados')->insert(['id' => 1]);
        DB::table('participantes')->insert(['id' => 1]);
        DB::table('instructores')->insert(['id' => 1]);

        DB::table('diplomado_participante')->insert([
            'id' => 1,
            'diplomado_id' => 1,
            'participante_id' => 1,
            'estatus' => 2,
            'carta_compromiso' => 'cartas/compromiso/demo.pdf',
            'numero_registro' => 'TNM-169-01-2026/01',
            'comentario_revision' => 'Comentario de participante',
        ]);

        DB::table('diplomado_instructor')->insert([
            'id' => 1,
            'diplomado_id' => 1,
            'instructor_id' => 1,
            'estatus' => 2,
            'carta_terminacion' => 'cartas/terminacion/demo.pdf',
            'numero_registro' => 'TNM-169-01-2026/I-01',
            'comentario_revision' => 'Comentario de instructor',
        ]);
    }

    private function migracion(): object
    {
        return require base_path('database/migrations/2026_12_08_000700_make_diplomado_relations_required.php');
    }

    private function assertColumnaObligatoria(string $tabla, string $columna): void
    {
        $info = collect(DB::select("pragma table_info('{$tabla}')"))->firstWhere('name', $columna);

        $this->assertNotNull($info, "Falta la columna {$columna} en {$tabla}");
        $this->assertSame(1, (int) $info->notnull, "{$tabla}.{$columna} debería ser NOT NULL");
    }

    private function assertColumnaOpcional(string $tabla, string $columna): void
    {
        $info = collect(DB::select("pragma table_info('{$tabla}')"))->firstWhere('name', $columna);

        $this->assertNotNull($info, "Falta la columna {$columna} en {$tabla}");
        $this->assertSame(0, (int) $info->notnull, "{$tabla}.{$columna} debería ser nulable");
    }

    private function reglaBorrado(string $tabla, string $columna): string
    {
        $fk = collect(DB::select("pragma foreign_key_list('{$tabla}')"))->firstWhere('from', $columna);

        $this->assertNotNull($fk, "Falta la clave foránea de {$tabla}.{$columna}");

        return strtoupper($fk->on_delete);
    }
}
