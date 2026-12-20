<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cursos', function (Blueprint $table) {
            $table->foreignId('solicitud_curso_id')->nullable()->unique()
                ->constrained('solicitudes_curso')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            Schema::table('cursos', function (Blueprint $table) {
                $table->dropUnique(['solicitud_curso_id']);
            });
            Schema::table('cursos', function (Blueprint $table) {
                $table->dropColumn('solicitud_curso_id');
            });

            return;
        }

        Schema::table('cursos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('solicitud_curso_id');
        });
    }
};
