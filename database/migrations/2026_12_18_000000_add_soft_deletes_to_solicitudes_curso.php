<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega el archivo lógico de solicitudes de curso. Las solicitudes negadas
     * se conservan en el historial con `deleted_at`; las pendientes se eliminan
     * físicamente y las aceptadas no se pueden retirar.
     */
    public function up(): void
    {
        Schema::table('solicitudes_curso', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('solicitudes_curso', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
