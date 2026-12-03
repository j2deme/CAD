<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('registrocapacitacionesext', function (Blueprint $table) {
            $table->string('estado', 20)->default('pendiente')->index();
        });

        // Compatibilidad con registros previos: el rechazo dejaba de ser un
        // folio y pasa a ser un estado; los folios reales quedan validados.
        DB::table('registrocapacitacionesext')
            ->whereRaw('UPPER(TRIM(folio)) = ?', ['RECHAZADO'])
            ->update(['estado' => 'rechazado', 'folio' => null]);

        DB::table('registrocapacitacionesext')
            ->whereNotNull('folio')
            ->whereRaw("TRIM(folio) <> ''")
            ->update(['estado' => 'validado']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrocapacitacionesext', function (Blueprint $table) {
            $table->dropIndex(['estado']);
            $table->dropColumn('estado');
        });
    }
};
