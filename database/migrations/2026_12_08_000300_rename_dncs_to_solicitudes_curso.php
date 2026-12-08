<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLA_ANTIGUA = 'dncs';

    private const TABLA_NUEVA = 'solicitudes_curso';

    /**
     * Columnas que relacionan la tabla con otras; sus índices y claves
     * foráneas siguen el patrón `{tabla}_{columna}_foreign`.
     */
    private const COLUMNAS = [
        'user_id' => 'users',
        'departamento_id' => 'departamentos',
    ];

    public function up(): void
    {
        Schema::rename(self::TABLA_ANTIGUA, self::TABLA_NUEVA);

        foreach (self::COLUMNAS as $columna => $referenciada) {
            $this->renombrarRelacion(
                self::TABLA_NUEVA,
                $columna,
                $referenciada,
                self::TABLA_ANTIGUA.'_'.$columna.'_foreign',
                self::TABLA_NUEVA.'_'.$columna.'_foreign'
            );
        }
    }

    public function down(): void
    {
        Schema::rename(self::TABLA_NUEVA, self::TABLA_ANTIGUA);

        foreach (self::COLUMNAS as $columna => $referenciada) {
            $this->renombrarRelacion(
                self::TABLA_ANTIGUA,
                $columna,
                $referenciada,
                self::TABLA_NUEVA.'_'.$columna.'_foreign',
                self::TABLA_ANTIGUA.'_'.$columna.'_foreign'
            );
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
                ->cascadeOnDelete();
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
