<?php

namespace Tests\Feature\BaseDatos;

use App\Models\Datos_generale;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TelefonoInstitucionalTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->conexionOriginal = config('database.default');
        config([
            'database.connections.auditoria_nombres' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'database.default' => 'auditoria_nombres',
        ]);

        $conexion = DB::connection('auditoria_nombres');
        $this->assertSame('sqlite', $conexion->getDriverName());
        $this->assertSame(':memory:', $conexion->getDatabaseName());

        Schema::create('datos_generales', function (Blueprint $table) {
            $table->id();
            $table->string('tel_institucional')->nullable();
        });
    }

    protected function tearDown(): void
    {
        DB::purge('auditoria_nombres');
        config(['database.default' => $this->conexionOriginal]);

        parent::tearDown();
    }

    public function test_el_renombre_conserva_los_valores_y_la_nulabilidad(): void
    {
        DB::table('datos_generales')->insert([
            ['id' => 1, 'tel_institucional' => '555-0101'],
            ['id' => 2, 'tel_institucional' => null],
        ]);

        $migracion = require base_path('database/migrations/2026_12_07_000000_rename_tel_institucional_in_datos_generales_table.php');
        $migracion->up();

        $this->assertFalse(Schema::hasColumn('datos_generales', 'tel_institucional'));
        $this->assertTrue(Schema::hasColumn('datos_generales', 'telefono_institucional'));
        $this->assertSame('555-0101', DB::table('datos_generales')->where('id', 1)->value('telefono_institucional'));
        $this->assertNull(DB::table('datos_generales')->where('id', 2)->value('telefono_institucional'));

        DB::table('datos_generales')->insert(['id' => 3, 'telefono_institucional' => null]);
        $this->assertNull(DB::table('datos_generales')->where('id', 3)->value('telefono_institucional'));

        $datos = Datos_generale::findOrFail(1);
        $this->assertSame('555-0101', $datos->telefono_institucional);
        $this->assertContains('telefono_institucional', $datos->getFillable());
        $this->assertNotContains('tel_institucional', $datos->getFillable());
    }

    public function test_revertir_el_renombre_conserva_los_valores(): void
    {
        DB::table('datos_generales')->insert([
            ['id' => 1, 'tel_institucional' => '555-0101'],
            ['id' => 2, 'tel_institucional' => null],
        ]);

        $migracion = require base_path('database/migrations/2026_12_07_000000_rename_tel_institucional_in_datos_generales_table.php');
        $migracion->up();
        $migracion->down();

        $this->assertTrue(Schema::hasColumn('datos_generales', 'tel_institucional'));
        $this->assertFalse(Schema::hasColumn('datos_generales', 'telefono_institucional'));
        $this->assertSame('555-0101', DB::table('datos_generales')->where('id', 1)->value('tel_institucional'));
        $this->assertNull(DB::table('datos_generales')->where('id', 2)->value('tel_institucional'));
    }
}
