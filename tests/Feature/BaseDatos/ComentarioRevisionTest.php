<?php

namespace Tests\Feature\BaseDatos;

use App\Models\RegistroCapacitacionesExt;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Prueba aislada de la migración 000300 sobre el nombre anterior de la tabla.
 * El renombre de tabla e índice se prueba en CapacitacionesExternasTest.
 */
class ComentarioRevisionTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->conexionOriginal = config('database.default');
        config([
            'database.connections.auditoria_comentario' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'database.default' => 'auditoria_comentario',
        ]);

        $conexion = DB::connection('auditoria_comentario');
        $this->assertSame('sqlite', $conexion->getDriverName());
        $this->assertSame(':memory:', $conexion->getDatabaseName());

        Schema::create('registrocapacitacionesext', function (Blueprint $table) {
            $table->id();
            $table->string('status')->nullable();
        });
    }

    protected function tearDown(): void
    {
        DB::purge('auditoria_comentario');
        config(['database.default' => $this->conexionOriginal]);

        parent::tearDown();
    }

    public function test_el_renombre_conserva_los_comentarios_de_revision(): void
    {
        DB::table('registrocapacitacionesext')->insert([
            ['id' => 1, 'status' => 'Falta evidencia legible.'],
            ['id' => 2, 'status' => null],
        ]);

        $migracion = require base_path('database/migrations/2026_12_07_000300_rename_status_to_comentario_revision.php');
        $migracion->up();

        $this->assertFalse(Schema::hasColumn('registrocapacitacionesext', 'status'));
        $this->assertTrue(Schema::hasColumn('registrocapacitacionesext', 'comentario_revision'));

        $this->assertSame(
            'Falta evidencia legible.',
            DB::table('registrocapacitacionesext')->where('id', 1)->value('comentario_revision')
        );
        $this->assertNull(
            DB::table('registrocapacitacionesext')->where('id', 2)->value('comentario_revision')
        );

        $modelo = new RegistroCapacitacionesExt();
        $this->assertContains('comentario_revision', $modelo->getFillable());
        $this->assertNotContains('status', $modelo->getFillable());
    }

    public function test_revertir_el_renombre_conserva_los_comentarios_de_revision(): void
    {
        DB::table('registrocapacitacionesext')->insert([
            ['id' => 1, 'status' => 'Registro de rechazo para demostración.'],
        ]);

        $migracion = require base_path('database/migrations/2026_12_07_000300_rename_status_to_comentario_revision.php');
        $migracion->up();
        $migracion->down();

        $this->assertTrue(Schema::hasColumn('registrocapacitacionesext', 'status'));
        $this->assertFalse(Schema::hasColumn('registrocapacitacionesext', 'comentario_revision'));
        $this->assertSame(
            'Registro de rechazo para demostración.',
            DB::table('registrocapacitacionesext')->where('id', 1)->value('status')
        );
    }
}
