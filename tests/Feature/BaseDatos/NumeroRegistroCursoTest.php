<?php

namespace Tests\Feature\BaseDatos;

use App\Models\Curso;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NumeroRegistroCursoTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->conexionOriginal = config('database.default');
        config([
            'database.connections.auditoria_numero_registro' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'database.default' => 'auditoria_numero_registro',
        ]);

        $conexion = DB::connection('auditoria_numero_registro');
        $this->assertSame('sqlite', $conexion->getDriverName());
        $this->assertSame(':memory:', $conexion->getDatabaseName());

        Schema::create('cursos', function (Blueprint $table) {
            $table->id();
            $table->string('no_registro');
        });
    }

    protected function tearDown(): void
    {
        DB::purge('auditoria_numero_registro');
        config(['database.default' => $this->conexionOriginal]);

        parent::tearDown();
    }

    public function test_el_renombre_conserva_los_numeros_de_registro_del_curso(): void
    {
        DB::table('cursos')->insert([
            ['id' => 1, 'no_registro' => 'CUR-2026-001'],
            ['id' => 2, 'no_registro' => 'CUR-2026-002'],
        ]);

        $migracion = require base_path('database/migrations/2026_12_07_000500_rename_no_registro_to_numero_registro_in_cursos_table.php');
        $migracion->up();

        $this->assertFalse(Schema::hasColumn('cursos', 'no_registro'));
        $this->assertTrue(Schema::hasColumn('cursos', 'numero_registro'));

        $this->assertSame('CUR-2026-001', DB::table('cursos')->where('id', 1)->value('numero_registro'));
        $this->assertSame('CUR-2026-002', DB::table('cursos')->where('id', 2)->value('numero_registro'));

        $modelo = new Curso();
        $this->assertContains('numero_registro', $modelo->getFillable());
        $this->assertNotContains('no_registro', $modelo->getFillable());
    }

    public function test_revertir_el_renombre_conserva_los_numeros_de_registro(): void
    {
        DB::table('cursos')->insert([
            'id' => 1,
            'no_registro' => 'CUR-2026-001',
        ]);

        $migracion = require base_path('database/migrations/2026_12_07_000500_rename_no_registro_to_numero_registro_in_cursos_table.php');
        $migracion->up();
        $migracion->down();

        $this->assertTrue(Schema::hasColumn('cursos', 'no_registro'));
        $this->assertFalse(Schema::hasColumn('cursos', 'numero_registro'));
        $this->assertSame('CUR-2026-001', DB::table('cursos')->where('id', 1)->value('no_registro'));
    }
}
