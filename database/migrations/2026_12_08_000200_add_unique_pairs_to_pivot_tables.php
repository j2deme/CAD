<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('curso_participante', function (Blueprint $table) {
            $table->unique(
                ['curso_id', 'participante_id'],
                'curso_participante_curso_id_participante_id_unique'
            );
        });

        Schema::table('curso_instructor', function (Blueprint $table) {
            $table->unique(
                ['curso_id', 'instructor_id'],
                'curso_instructor_curso_id_instructor_id_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('curso_participante', function (Blueprint $table) {
            $table->dropUnique('curso_participante_curso_id_participante_id_unique');
        });

        Schema::table('curso_instructor', function (Blueprint $table) {
            $table->dropUnique('curso_instructor_curso_id_instructor_id_unique');
        });
    }
};
