<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modulos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('diplomado_id')->constrained('diplomados')->cascadeOnDelete();
            $table->foreignId('instructore_id')->nullable()->constrained('instructores')->nullOnDelete();
            $table->unsignedInteger('numero');
            $table->string('nombre');
            $table->date('fecha_inicio');
            $table->date('fecha_termino');
            $table->unsignedInteger('duracion')->nullable();
            $table->timestamps();

            $table->unique(['diplomado_id', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modulos');
    }
};
