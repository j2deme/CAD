<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Conserva el texto que explica el origen cuando la jefatura elige "Otro".
     * Es opcional en la base para no romper registros históricos; la
     * obligatoriedad se valida en el formulario cuando el origen es "Otro".
     */
    public function up(): void
    {
        Schema::table('solicitudes_curso', function (Blueprint $table) {
            $table->string('origen_otro')->nullable()->after('origen');
        });
    }

    public function down(): void
    {
        Schema::table('solicitudes_curso', function (Blueprint $table) {
            $table->dropColumn('origen_otro');
        });
    }
};
