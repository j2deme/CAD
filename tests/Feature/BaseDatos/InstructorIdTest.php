<?php

namespace Tests\Feature\BaseDatos;

use App\Models\Curso;
use App\Models\Diplomado;
use App\Models\Instructor;
use App\Models\Modulo;
use App\Models\solicitud_instructore;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InstructorIdTest extends TestCase
{
    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->conexionOriginal = config('database.default');
        config([
            'database.connections.auditoria_instructor' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
            'database.default' => 'auditoria_instructor',
        ]);

        $conexion = DB::connection('auditoria_instructor');
        $this->assertSame('sqlite', $conexion->getDriverName());
        $this->assertSame(':memory:', $conexion->getDatabaseName());

        Schema::create('cursos_instructores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('instructore_id');
        });

        Schema::create('modulos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('instructore_id')->nullable();
        });

        Schema::create('solicitud_instructores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('instructore_id')->nullable();
        });
    }

    protected function tearDown(): void
    {
        DB::purge('auditoria_instructor');
        config(['database.default' => $this->conexionOriginal]);

        parent::tearDown();
    }

    public function test_el_renombre_conserva_los_instructores_asociados(): void
    {
        DB::table('cursos_instructores')->insert(['id' => 1, 'instructore_id' => 7]);
        DB::table('modulos')->insert(['id' => 1, 'instructore_id' => 8]);
        DB::table('solicitud_instructores')->insert(['id' => 1, 'instructore_id' => null]);

        $migracion = require base_path('database/migrations/2026_12_07_000200_rename_instructore_id_to_instructor_id.php');
        $migracion->up();

        foreach (['cursos_instructores', 'modulos', 'solicitud_instructores'] as $tabla) {
            $this->assertFalse(Schema::hasColumn($tabla, 'instructore_id'), $tabla);
            $this->assertTrue(Schema::hasColumn($tabla, 'instructor_id'), $tabla);
        }

        $this->assertSame(7, (int) DB::table('cursos_instructores')->value('instructor_id'));
        $this->assertSame(8, (int) DB::table('modulos')->value('instructor_id'));
        $this->assertNull(DB::table('solicitud_instructores')->value('instructor_id'));
    }

    public function test_revertir_el_renombre_conserva_los_instructores_asociados(): void
    {
        DB::table('cursos_instructores')->insert(['id' => 1, 'instructore_id' => 7]);

        $migracion = require base_path('database/migrations/2026_12_07_000200_rename_instructore_id_to_instructor_id.php');
        $migracion->up();
        $migracion->down();

        foreach (['cursos_instructores', 'modulos', 'solicitud_instructores'] as $tabla) {
            $this->assertTrue(Schema::hasColumn($tabla, 'instructore_id'), $tabla);
            $this->assertFalse(Schema::hasColumn($tabla, 'instructor_id'), $tabla);
        }

        $this->assertSame(7, (int) DB::table('cursos_instructores')->value('instructore_id'));
    }

    public function test_las_relaciones_eloquent_apuntan_a_la_columna_nueva(): void
    {
        $this->assertSame('instructores', (new Instructor())->getTable());
        $this->assertSame('instructor_id', (new Modulo())->instructor()->getForeignKeyName());
        $this->assertSame('instructor_id', (new Instructor())->modulos()->getForeignKeyName());
        $this->assertSame('instructor_id', (new Instructor())->solicitudInstructores()->getForeignKeyName());
        $this->assertSame('instructor_id', (new Curso())->instructores()->getRelatedPivotKeyName());
        $this->assertSame('instructor_id', (new Diplomado())->instructor()->getRelatedPivotKeyName());
        $this->assertSame('instructor_id', (new solicitud_instructore())->instructor()->getForeignKeyName());
    }
}
