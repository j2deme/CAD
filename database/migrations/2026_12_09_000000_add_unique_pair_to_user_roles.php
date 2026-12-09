<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Impide que una cuenta acumule la misma asignación de rol más de una vez.
     *
     * La migración no borra datos: si detecta pares repetidos, se detiene y los
     * informa para que se depuren de forma explícita.
     */
    public function up(): void
    {
        $duplicados = DB::table('user_roles')
            ->select('user_id', 'role_id', DB::raw('COUNT(*) as total'))
            ->groupBy('user_id', 'role_id')
            ->having('total', '>', 1)
            ->get();

        if ($duplicados->isNotEmpty()) {
            $detalle = $duplicados
                ->map(fn ($fila) => "user_id {$fila->user_id}, role_id {$fila->role_id} ({$fila->total} veces)")
                ->implode('; ');

            throw new RuntimeException(
                'No se puede agregar la unicidad a user_roles: existen asignaciones repetidas. '.
                'Depura los pares antes de migrar: '.$detalle
            );
        }

        Schema::table('user_roles', function (Blueprint $table) {
            $table->unique(['user_id', 'role_id'], 'user_roles_user_id_role_id_unique');
        });
    }

    public function down(): void
    {
        // MariaDB puede usar el índice único como soporte de la clave foránea
        // de user_id. Se restituye un índice simple antes de retirarlo.
        if (DB::getDriverName() !== 'sqlite') {
            $indices = collect(DB::select('SHOW INDEX FROM user_roles'))->pluck('Key_name');

            if (! $indices->contains('user_roles_user_id_foreign')) {
                Schema::table('user_roles', function (Blueprint $table) {
                    $table->index('user_id', 'user_roles_user_id_foreign');
                });
            }
        }

        Schema::table('user_roles', function (Blueprint $table) {
            $table->dropUnique('user_roles_user_id_role_id_unique');
        });
    }
};
