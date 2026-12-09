<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Retira users.nombre porque el nombre canónico vive en datos_generales.
     *
     * No borra datos en silencio: si una cuenta tiene nombre y no tiene fila en
     * datos_generales, aborta y la informa. Si los datos generales existen pero
     * su nombre está vacío, copia el valor antes de retirar la columna.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'nombre')) {
            return;
        }

        $huerfanas = DB::table('users')
            ->whereNotNull('nombre')
            ->where('nombre', '<>', '')
            ->whereNotExists(function ($consulta) {
                $consulta->select(DB::raw(1))
                    ->from('datos_generales')
                    ->whereColumn('datos_generales.user_id', 'users.id');
            })
            ->select('id', 'email')
            ->get();

        if ($huerfanas->isNotEmpty()) {
            $detalle = $huerfanas
                ->map(fn ($fila) => "id {$fila->id} ({$fila->email})")
                ->implode('; ');

            throw new \RuntimeException(
                'No se puede retirar users.nombre: hay cuentas con nombre y sin datos_generales. '.
                'Crea sus datos generales antes de migrar: '.$detalle
            );
        }

        DB::table('users')
            ->whereNotNull('nombre')
            ->where('nombre', '<>', '')
            ->orderBy('id')
            ->chunkById(100, function ($usuarios) {
                foreach ($usuarios as $usuario) {
                    DB::table('datos_generales')
                        ->where('user_id', $usuario->id)
                        ->where(function ($consulta) {
                            $consulta->whereNull('nombre')->orWhere('nombre', '');
                        })
                        ->update([
                            'nombre' => $usuario->nombre,
                            'updated_at' => now(),
                        ]);
                }
            });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('nombre');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'nombre')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('nombre')->nullable()->after('email');
            });
        }

        DB::table('users')->orderBy('id')->chunkById(100, function ($usuarios) {
            foreach ($usuarios as $usuario) {
                $nombre = DB::table('datos_generales')
                    ->where('user_id', $usuario->id)
                    ->value('nombre');

                if ($nombre !== null && $nombre !== '') {
                    DB::table('users')
                        ->where('id', $usuario->id)
                        ->update(['nombre' => $nombre]);
                }
            }
        });
    }
};
