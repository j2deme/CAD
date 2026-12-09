<?php

namespace Tests\Feature\BaseDatos;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Guardarraíl del entorno de pruebas.
 *
 * El contenedor de desarrollo exporta DB_CONNECTION=mysql; si la suite dejara
 * de aislarse, RefreshDatabase migraría y vaciaría la base de desarrollo. Este
 * test falla de inmediato si eso ocurre.
 */
class EntornoPruebasTest extends TestCase
{
    public function test_la_suite_usa_sqlite_en_memoria(): void
    {
        $conexion = DB::connection();

        $this->assertSame('sqlite', $conexion->getDriverName(), 'La suite debe usar SQLite, no la base de desarrollo.');
        $this->assertSame(':memory:', $conexion->getDatabaseName(), 'La suite debe usar SQLite en memoria.');
    }
}
