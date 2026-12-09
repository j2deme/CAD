<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Vincula cada capacitación externa con la cuenta que la capturó.
     *
     * `correo` se conserva como dato histórico: los folios y constancias ya
     * emitidos lo referencian y un registro puede sobrevivir a su cuenta.
     * El vínculo se rellena por coincidencia de correo y queda nulo cuando no
     * existe una cuenta asociada.
     */
    public function up(): void
    {
        if (Schema::hasColumn('capacitaciones_externas', 'user_id')) {
            return;
        }

        $sqlite = DB::connection()->getDriverName() === 'sqlite';

        Schema::table('capacitaciones_externas', function (Blueprint $table) use ($sqlite) {
            if ($sqlite) {
                $table->unsignedBigInteger('user_id')->nullable()->index();
            } else {
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            }
        });

        DB::table('capacitaciones_externas')
            ->orderBy('id')
            ->chunkById(100, function ($registros) {
                foreach ($registros as $registro) {
                    $usuarioId = DB::table('users')
                        ->where('email', $registro->correo)
                        ->value('id');

                    if ($usuarioId) {
                        DB::table('capacitaciones_externas')
                            ->where('id', $registro->id)
                            ->update(['user_id' => $usuarioId]);
                    }
                }
            });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('capacitaciones_externas', 'user_id')) {
            return;
        }

        if (DB::connection()->getDriverName() === 'sqlite') {
            Schema::table('capacitaciones_externas', function (Blueprint $table) {
                $table->dropIndex(['user_id']);
            });
        } else {
            Schema::table('capacitaciones_externas', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
            });
        }

        Schema::table('capacitaciones_externas', function (Blueprint $table) {
            $table->dropColumn('user_id');
        });
    }
};
