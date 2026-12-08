<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega el archivo lógico de diplomados. El borrado físico se reserva
     * para diplomados sin dependencias; los que tienen solicitudes, módulos
     * o calificaciones se archivan y conservan su historial.
     */
    public function up(): void
    {
        Schema::table('diplomados', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('diplomados', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
