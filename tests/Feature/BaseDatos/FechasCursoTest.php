<?php

namespace Tests\Feature\BaseDatos;

use App\Models\Curso;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FechasCursoTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->conexionOriginal = config('database.default');
        config([
            'database.connections.auditoria_fechas' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'database.default' => 'auditoria_fechas',
        ]);

        $conexion = DB::connection('auditoria_fechas');
        $this->assertSame('sqlite', $conexion->getDriverName());
        $this->assertSame(':memory:', $conexion->getDatabaseName());

        Schema::create('cursos', function (Blueprint $table) {
            $table->id();
            $table->date('fdi');
            $table->date('fdf');
        });
    }

    protected function tearDown(): void
    {
        DB::purge('auditoria_fechas');
        config(['database.default' => $this->conexionOriginal]);

        parent::tearDown();
    }

    public function test_el_renombre_conserva_las_fechas_de_los_cursos(): void
    {
        DB::table('cursos')->insert([
            ['id' => 1, 'fdi' => '2026-01-12', 'fdf' => '2026-01-16'],
            ['id' => 2, 'fdi' => '2026-02-02', 'fdf' => '2026-02-20'],
        ]);

        $migracion = require base_path('database/migrations/2026_12_07_000100_rename_fdi_fdf_in_cursos_table.php');
        $migracion->up();

        $this->assertFalse(Schema::hasColumn('cursos', 'fdi'));
        $this->assertFalse(Schema::hasColumn('cursos', 'fdf'));
        $this->assertTrue(Schema::hasColumn('cursos', 'fecha_inicio'));
        $this->assertTrue(Schema::hasColumn('cursos', 'fecha_termino'));

        $primero = DB::table('cursos')->where('id', 1)->first();
        $segundo = DB::table('cursos')->where('id', 2)->first();

        $this->assertSame('2026-01-12', $primero->fecha_inicio);
        $this->assertSame('2026-01-16', $primero->fecha_termino);
        $this->assertSame('2026-02-02', $segundo->fecha_inicio);
        $this->assertSame('2026-02-20', $segundo->fecha_termino);

        $curso = new Curso();
        $this->assertContains('fecha_inicio', $curso->getFillable());
        $this->assertContains('fecha_termino', $curso->getFillable());
        $this->assertNotContains('fdi', $curso->getFillable());
        $this->assertNotContains('fdf', $curso->getFillable());
    }

    public function test_revertir_el_renombre_conserva_las_fechas(): void
    {
        DB::table('cursos')->insert([
            ['id' => 1, 'fdi' => '2026-01-12', 'fdf' => '2026-01-16'],
        ]);

        $migracion = require base_path('database/migrations/2026_12_07_000100_rename_fdi_fdf_in_cursos_table.php');
        $migracion->up();
        $migracion->down();

        $this->assertTrue(Schema::hasColumn('cursos', 'fdi'));
        $this->assertTrue(Schema::hasColumn('cursos', 'fdf'));
        $this->assertFalse(Schema::hasColumn('cursos', 'fecha_inicio'));
        $this->assertFalse(Schema::hasColumn('cursos', 'fecha_termino'));

        $curso = DB::table('cursos')->where('id', 1)->first();
        $this->assertSame('2026-01-12', $curso->fdi);
        $this->assertSame('2026-01-16', $curso->fdf);
    }
}
