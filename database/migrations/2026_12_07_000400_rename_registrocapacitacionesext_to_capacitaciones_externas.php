<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('registrocapacitacionesext', 'capacitaciones_externas');

        $this->renombrarIndice(
            'capacitaciones_externas',
            'registrocapacitacionesext_estado_index',
            'capacitaciones_externas_estado_index'
        );
    }

    public function down(): void
    {
        $this->renombrarIndice(
            'capacitaciones_externas',
            'capacitaciones_externas_estado_index',
            'registrocapacitacionesext_estado_index'
        );

        Schema::rename('capacitaciones_externas', 'registrocapacitacionesext');
    }

    private function renombrarIndice(string $tabla, string $antiguo, string $nuevo): void
    {
        $conexion = DB::connection();

        if ($conexion->getDriverName() === 'sqlite') {
            $existe = $conexion->selectOne(
                "select name from sqlite_master where type = 'index' and tbl_name = ? and name = ?",
                [$tabla, $antiguo]
            );

            if (!$existe) {
                return;
            }

            $conexion->statement('drop index "'.$antiguo.'"');
            $conexion->statement('create index "'.$nuevo.'" on "'.$tabla.'" ("estado")');

            return;
        }

        $existe = $conexion->selectOne(
            'select index_name from information_schema.statistics where table_schema = database() and table_name = ? and index_name = ? limit 1',
            [$tabla, $antiguo]
        );

        if (!$existe) {
            return;
        }

        $conexion->statement("alter table `{$tabla}` rename index `{$antiguo}` to `{$nuevo}`");
    }
};
