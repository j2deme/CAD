<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('datos_generales', function (Blueprint $table) {
            $table->renameColumn('tel_institucional', 'telefono_institucional');
        });
    }

    public function down(): void
    {
        Schema::table('datos_generales', function (Blueprint $table) {
            $table->renameColumn('telefono_institucional', 'tel_institucional');
        });
    }
};
