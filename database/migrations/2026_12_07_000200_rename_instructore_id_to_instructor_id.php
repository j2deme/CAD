<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->renombrar(
            'cursos_instructores',
            'cursos_instructores_instructore_id_foreign',
            'cascade'
        );

        $this->renombrar(
            'modulos',
            'modulos_instructore_id_foreign',
            'null'
        );

        $this->renombrar(
            'solicitud_instructores',
            'solicitud_instructores_instructore_id_foreign',
            'null'
        );
    }

    public function down(): void
    {
        $this->revertir(
            'cursos_instructores',
            'cursos_instructores_instructor_id_foreign',
            'cursos_instructores_instructore_id_foreign',
            'cascade'
        );

        $this->revertir(
            'modulos',
            'modulos_instructor_id_foreign',
            'modulos_instructore_id_foreign',
            'null'
        );

        $this->revertir(
            'solicitud_instructores',
            'solicitud_instructores_instructor_id_foreign',
            'solicitud_instructores_instructore_id_foreign',
            'null'
        );
    }

    private function renombrar(string $tabla, string $claveForanea, string $reglaEliminacion): void
    {
        $this->quitarClaveForanea($tabla, $claveForanea);

        Schema::table($tabla, function (Blueprint $table) {
            $table->renameColumn('instructore_id', 'instructor_id');
        });

        $this->agregarClaveForanea($tabla, 'instructor_id', $reglaEliminacion, null);
    }

    private function revertir(string $tabla, string $claveForanea, string $nombreOriginal, string $reglaEliminacion): void
    {
        $this->quitarClaveForanea($tabla, $claveForanea);

        Schema::table($tabla, function (Blueprint $table) {
            $table->renameColumn('instructor_id', 'instructore_id');
        });

        $this->agregarClaveForanea($tabla, 'instructore_id', $reglaEliminacion, $nombreOriginal);
    }

    private function quitarClaveForanea(string $tabla, string $claveForanea): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table($tabla, function (Blueprint $table) use ($claveForanea) {
            $table->dropForeign($claveForanea);
        });
    }

    private function agregarClaveForanea(string $tabla, string $columna, string $reglaEliminacion, ?string $nombre): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table($tabla, function (Blueprint $table) use ($columna, $reglaEliminacion, $nombre) {
            $clave = $table->foreign($columna, $nombre)->references('id')->on('instructores');

            if ($reglaEliminacion === 'cascade') {
                $clave->cascadeOnDelete();
            } else {
                $clave->nullOnDelete();
            }
        });
    }
};
