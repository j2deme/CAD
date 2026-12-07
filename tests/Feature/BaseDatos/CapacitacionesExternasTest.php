<?php

namespace Tests\Feature\BaseDatos;

use App\Models\RegistroCapacitacionesExt;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CapacitacionesExternasTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->conexionOriginal = config('database.default');
        config([
            'database.connections.auditoria_capacitaciones' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'database.default' => 'auditoria_capacitaciones',
        ]);

        $conexion = DB::connection('auditoria_capacitaciones');
        $this->assertSame('sqlite', $conexion->getDriverName());
        $this->assertSame(':memory:', $conexion->getDatabaseName());

        Schema::create('registrocapacitacionesext', function (Blueprint $table) {
            $table->id();
            $table->string('estado', 20)->default('pendiente')->index('registrocapacitacionesext_estado_index');
            $table->string('comentario_revision')->nullable();
        });
    }

    protected function tearDown(): void
    {
        DB::purge('auditoria_capacitaciones');
        config(['database.default' => $this->conexionOriginal]);

        parent::tearDown();
    }

    public function test_el_renombre_conserva_registros_e_indice(): void
    {
        DB::table('registrocapacitacionesext')->insert([
            [
                'id' => 1,
                'estado' => 'validado',
                'comentario_revision' => 'Validación de demostración.',
            ],
            [
                'id' => 2,
                'estado' => 'pendiente',
                'comentario_revision' => null,
            ],
        ]);

        $migracion = require base_path('database/migrations/2026_12_07_000400_rename_registrocapacitacionesext_to_capacitaciones_externas.php');
        $migracion->up();

        $this->assertFalse(Schema::hasTable('registrocapacitacionesext'));
        $this->assertTrue(Schema::hasTable('capacitaciones_externas'));

        $this->assertSame('Validación de demostración.', DB::table('capacitaciones_externas')->where('id', 1)->value('comentario_revision'));
        $this->assertNull(DB::table('capacitaciones_externas')->where('id', 2)->value('comentario_revision'));
        $this->assertSame('validado', DB::table('capacitaciones_externas')->where('id', 1)->value('estado'));

        $indices = DB::select("select name from sqlite_master where type = 'index' and tbl_name = ?", ['capacitaciones_externas']);
        $nombres = array_map(fn ($indice) => $indice->name, $indices);

        $this->assertContains('capacitaciones_externas_estado_index', $nombres);
        $this->assertNotContains('registrocapacitacionesext_estado_index', $nombres);

        $this->assertSame('capacitaciones_externas', (new RegistroCapacitacionesExt())->getTable());
    }

    public function test_revertir_el_renombre_restaura_tabla_e_indice(): void
    {
        DB::table('registrocapacitacionesext')->insert([
            'id' => 1,
            'estado' => 'rechazado',
            'comentario_revision' => 'Documento ilegible.',
        ]);

        $migracion = require base_path('database/migrations/2026_12_07_000400_rename_registrocapacitacionesext_to_capacitaciones_externas.php');
        $migracion->up();
        $migracion->down();

        $this->assertTrue(Schema::hasTable('registrocapacitacionesext'));
        $this->assertFalse(Schema::hasTable('capacitaciones_externas'));
        $this->assertSame('Documento ilegible.', DB::table('registrocapacitacionesext')->where('id', 1)->value('comentario_revision'));

        $indices = DB::select("select name from sqlite_master where type = 'index' and tbl_name = ?", ['registrocapacitacionesext']);
        $nombres = array_map(fn ($indice) => $indice->name, $indices);

        $this->assertContains('registrocapacitacionesext_estado_index', $nombres);
        $this->assertNotContains('capacitaciones_externas_estado_index', $nombres);
    }
}
