<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitud_docentes', function (Blueprint $table) {
            $table->foreignId('diplomado_id')->nullable()->after('id')
                ->constrained('diplomados')->nullOnDelete();
            $table->foreignId('participante_id')->nullable()->after('diplomado_id')
                ->constrained('participantes')->nullOnDelete();
            $table->unsignedTinyInteger('estatus')->default(0)->after('participante_id');
            $table->string('carta_compromiso')->nullable()->after('estatus');
        });

        Schema::table('solicitud_instructores', function (Blueprint $table) {
            $table->foreignId('diplomado_id')->nullable()->after('id')
                ->constrained('diplomados')->nullOnDelete();
            $table->foreignId('instructore_id')->nullable()->after('diplomado_id')
                ->constrained('instructores')->nullOnDelete();
            $table->unsignedTinyInteger('estatus')->default(0)->after('instructore_id');
            $table->string('carta_terminacion')->nullable()->after('estatus');
        });
    }

    public function down(): void
    {
        Schema::table('solicitud_docentes', function (Blueprint $table) {
            $table->dropForeign(['diplomado_id']);
            $table->dropForeign(['participante_id']);
            $table->dropColumn(['diplomado_id', 'participante_id', 'estatus', 'carta_compromiso']);
        });

        Schema::table('solicitud_instructores', function (Blueprint $table) {
            $table->dropForeign(['diplomado_id']);
            $table->dropForeign(['instructore_id']);
            $table->dropColumn(['diplomado_id', 'instructore_id', 'estatus', 'carta_terminacion']);
        });
    }
};
