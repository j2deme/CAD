<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tablas históricas y su nombre de dominio.
     *
     * Cada entrada indica la tabla nueva y las columnas que la relacionan con
     * otras tablas; sus índices y claves foráneas siguen el patrón
     * `{tabla}_{columna}_foreign`.
     */
    private const RELACIONES = [
        'solicitud_docentes' => [
            'nueva' => 'diplomado_participante',
            'columnas' => [
                'curso_id' => 'cursos',
                'diplomado_id' => 'diplomados',
                'participante_id' => 'participantes',
                'user_id' => 'users',
            ],
        ],
        'solicitud_instructores' => [
            'nueva' => 'diplomado_instructor',
            'columnas' => [
                'curso_id' => 'cursos',
                'diplomado_id' => 'diplomados',
                'instructor_id' => 'instructores',
                'user_id' => 'users',
            ],
        ],
    ];

    public function up(): void
    {
        foreach (self::RELACIONES as $antigua => $config) {
            $nueva = $config['nueva'];

            Schema::rename($antigua, $nueva);

            foreach ($config['columnas'] as $columna => $referenciada) {
                $this->renombrarRelacion(
                    $nueva,
                    $columna,
                    $referenciada,
                    "{$antigua}_{$columna}_foreign",
                    "{$nueva}_{$columna}_foreign"
                );
            }
        }
    }

    public function down(): void
    {
        foreach (self::RELACIONES as $antigua => $config) {
            $nueva = $config['nueva'];

            Schema::rename($nueva, $antigua);

            foreach ($config['columnas'] as $columna => $referenciada) {
                $this->renombrarRelacion(
                    $antigua,
                    $columna,
                    $referenciada,
                    "{$nueva}_{$columna}_foreign",
                    "{$antigua}_{$columna}_foreign"
                );
            }
        }
    }

    private function renombrarRelacion(string $tabla, string $columna, string $referenciada, string $claveAntigua, string $claveNueva): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->quitarClaveForanea($tabla, $claveAntigua);
        }

        $this->renombrarIndice($tabla, $columna, $claveAntigua, $claveNueva);

        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->agregarClaveForanea($tabla, $columna, $referenciada, $claveNueva);
        }
    }

    private function renombrarIndice(string $tabla, string $columna, string $antiguo, string $nuevo): void
    {
        $conexion = DB::connection();

        if ($conexion->getDriverName() === 'sqlite') {
            $existe = $conexion->selectOne(
                "select name from sqlite_master where type = 'index' and tbl_name = ? and name = ?",
                [$tabla, $antiguo]
            );

            if (! $existe) {
                return;
            }

            $conexion->statement('drop index "'.$antiguo.'"');
            $conexion->statement('create index "'.$nuevo.'" on "'.$tabla.'" ("'.$columna.'")');

            return;
        }

        $existe = $conexion->selectOne(
            'select index_name from information_schema.statistics where table_schema = database() and table_name = ? and index_name = ? limit 1',
            [$tabla, $antiguo]
        );

        if (! $existe) {
            return;
        }

        $conexion->statement("alter table `{$tabla}` rename index `{$antiguo}` to `{$nuevo}`");
    }

    private function quitarClaveForanea(string $tabla, string $clave): void
    {
        if (! $this->existeClaveForanea($tabla, $clave)) {
            return;
        }

        Schema::table($tabla, function (Blueprint $table) use ($clave) {
            $table->dropForeign($clave);
        });
    }

    private function agregarClaveForanea(string $tabla, string $columna, string $referenciada, string $clave): void
    {
        if ($this->existeClaveForanea($tabla, $clave)) {
            return;
        }

        Schema::table($tabla, function (Blueprint $table) use ($columna, $referenciada, $clave) {
            $table->foreign($columna, $clave)
                ->references('id')
                ->on($referenciada)
                ->nullOnDelete();
        });
    }

    private function existeClaveForanea(string $tabla, string $clave): bool
    {
        return DB::connection()->selectOne(
            "select constraint_name from information_schema.table_constraints where table_schema = database() and table_name = ? and constraint_name = ? and constraint_type = 'FOREIGN KEY' limit 1",
            [$tabla, $clave]
        ) !== null;
    }
};
