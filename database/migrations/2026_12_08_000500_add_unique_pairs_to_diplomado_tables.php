<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diplomado_participante', function (Blueprint $table) {
            $table->unique(
                ['diplomado_id', 'participante_id'],
                'diplomado_participante_diplomado_id_participante_id_unique'
            );
        });

        Schema::table('diplomado_instructor', function (Blueprint $table) {
            $table->unique(
                ['diplomado_id', 'instructor_id'],
                'diplomado_instructor_diplomado_id_instructor_id_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('diplomado_participante', function (Blueprint $table) {
            $table->dropUnique('diplomado_participante_diplomado_id_participante_id_unique');
        });

        Schema::table('diplomado_instructor', function (Blueprint $table) {
            $table->dropUnique('diplomado_instructor_diplomado_id_instructor_id_unique');
        });
    }
};
