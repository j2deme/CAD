<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calificacion_modulos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participante_id')->constrained('participantes')->cascadeOnDelete();
            $table->foreignId('modulo_id')->constrained('modulos')->cascadeOnDelete();
            $table->foreignId('diplomado_id')->constrained('diplomados')->cascadeOnDelete();
            $table->decimal('calificacion', 5, 2)->nullable();
            $table->timestamps();

            $table->unique(['participante_id', 'modulo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calificacion_modulos');
    }
};
