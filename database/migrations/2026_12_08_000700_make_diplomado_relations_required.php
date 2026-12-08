<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabla final y columna que identifica a la persona.
     */
    private const TABLAS = [
        'diplomado_participante' => [
            'persona' => 'participante_id',
            'referenciada' => 'participantes',
            'carta' => 'carta_compromiso',
        ],
        'diplomado_instructor' => [
            'persona' => 'instructor_id',
            'referenciada' => 'instructores',
            'carta' => 'carta_terminacion',
        ],
    ];

    public function up(): void
    {
        $this->asegurarSinNulos();

        foreach (self::TABLAS as $tabla => $config) {
            if (DB::connection()->getDriverName() === 'sqlite') {
                $this->reconstruirSqliteRequerido($tabla, $config);

                continue;
            }

            $this->aplicarMariaDbRequerido($tabla, $config);
        }
    }

    public function down(): void
    {
        foreach (self::TABLAS as $tabla => $config) {
            if (DB::connection()->getDriverName() === 'sqlite') {
                $this->reconstruirSqliteOpcional($tabla, $config);

                continue;
            }

            $this->aplicarMariaDbOpcional($tabla, $config);
        }
    }

    /**
     * Una fila sin diplomado o sin persona no puede migrarse sin decidir antes
     * qué hacer con ella. Se aborta para no borrar ni reasignar datos en
     * silencio.
     */
    private function asegurarSinNulos(): void
    {
        foreach (self::TABLAS as $tabla => $config) {
            $persona = $config['persona'];

            $huerfanas = DB::table($tabla)
                ->whereNull('diplomado_id')
                ->orWhereNull($persona)
                ->count();

            if ($huerfanas > 0) {
                throw new RuntimeException(
                    "La tabla {$tabla} tiene {$huerfanas} filas sin diplomado o sin {$persona}. ".
                    'Corrige o elimina esas filas antes de aplicar la migración.'
                );
            }
        }
    }

    private function aplicarMariaDbRequerido(string $tabla, array $config): void
    {
        $persona = $config['persona'];
        $referenciada = $config['referenciada'];

        $this->quitarClaveForanea($tabla, "{$tabla}_diplomado_id_foreign");
        $this->quitarClaveForanea($tabla, "{$tabla}_{$persona}_foreign");

        DB::connection()->statement(
            "alter table `{$tabla}` modify `diplomado_id` bigint unsigned not null"
        );
        DB::connection()->statement(
            "alter table `{$tabla}` modify `{$persona}` bigint unsigned not null"
        );

        Schema::table($tabla, function (Blueprint $table) use ($tabla, $persona, $referenciada) {
            $table->foreign('diplomado_id', "{$tabla}_diplomado_id_foreign")
                ->references('id')
                ->on('diplomados')
                ->restrictOnDelete();

            $table->foreign($persona, "{$tabla}_{$persona}_foreign")
                ->references('id')
                ->on($referenciada)
                ->cascadeOnDelete();
        });
    }

    private function aplicarMariaDbOpcional(string $tabla, array $config): void
    {
        $persona = $config['persona'];
        $referenciada = $config['referenciada'];

        $this->quitarClaveForanea($tabla, "{$tabla}_diplomado_id_foreign");
        $this->quitarClaveForanea($tabla, "{$tabla}_{$persona}_foreign");

        DB::connection()->statement(
            "alter table `{$tabla}` modify `diplomado_id` bigint unsigned null"
        );
        DB::connection()->statement(
            "alter table `{$tabla}` modify `{$persona}` bigint unsigned null"
        );

        Schema::table($tabla, function (Blueprint $table) use ($tabla, $persona, $referenciada) {
            $table->foreign('diplomado_id', "{$tabla}_diplomado_id_foreign")
                ->references('id')
                ->on('diplomados')
                ->nullOnDelete();

            $table->foreign($persona, "{$tabla}_{$persona}_foreign")
                ->references('id')
                ->on($referenciada)
                ->nullOnDelete();
        });
    }

    private function reconstruirSqliteRequerido(string $tabla, array $config): void
    {
        $temporal = $tabla.'_requerida';
        $persona = $config['persona'];
        $referenciada = $config['referenciada'];
        $carta = $config['carta'];

        $indiceDiplomado = "{$temporal}_diplomado_id_index";
        $indicePersona = "{$temporal}_{$persona}_index";
        $indiceUnico = "{$temporal}_diplomado_id_{$persona}_unique";

        Schema::dropIfExists($temporal);

        Schema::create($temporal, function (Blueprint $table) use ($persona, $referenciada, $carta, $indiceDiplomado, $indicePersona, $indiceUnico) {
            $table->id();
            $table->foreignId('diplomado_id')->constrained('diplomados')->restrictOnDelete();
            $table->foreignId($persona)->constrained($referenciada)->cascadeOnDelete();
            $table->unsignedTinyInteger('estatus')->default(0);
            $table->string($carta)->nullable();
            $table->string('numero_registro')->nullable();
            $table->text('comentario_revision')->nullable();
            $table->timestamps();

            $table->index('diplomado_id', $indiceDiplomado);
            $table->index($persona, $indicePersona);
            $table->unique(['diplomado_id', $persona], $indiceUnico);
        });

        DB::statement(
            "insert into \"{$temporal}\" ".
            "(id, diplomado_id, {$persona}, estatus, {$carta}, numero_registro, comentario_revision, created_at, updated_at) ".
            "select id, diplomado_id, {$persona}, estatus, {$carta}, numero_registro, comentario_revision, created_at, updated_at ".
            "from \"{$tabla}\""
        );

        Schema::drop($tabla);
        Schema::rename($temporal, $tabla);

        $this->recrearIndiceSqlite($tabla, $indiceDiplomado, "{$tabla}_diplomado_id_foreign", ['diplomado_id']);
        $this->recrearIndiceSqlite($tabla, $indicePersona, "{$tabla}_{$persona}_foreign", [$persona]);
        $this->recrearIndiceSqlite(
            $tabla,
            $indiceUnico,
            "{$tabla}_diplomado_id_{$persona}_unique",
            ['diplomado_id', $persona],
            true
        );
    }

    private function reconstruirSqliteOpcional(string $tabla, array $config): void
    {
        $temporal = $tabla.'_opcional';
        $persona = $config['persona'];
        $referenciada = $config['referenciada'];
        $carta = $config['carta'];

        $indiceDiplomado = "{$temporal}_diplomado_id_index";
        $indicePersona = "{$temporal}_{$persona}_index";
        $indiceUnico = "{$temporal}_diplomado_id_{$persona}_unique";

        Schema::dropIfExists($temporal);

        Schema::create($temporal, function (Blueprint $table) use ($persona, $referenciada, $carta, $indiceDiplomado, $indicePersona, $indiceUnico) {
            $table->id();
            $table->foreignId('diplomado_id')->nullable()->constrained('diplomados')->nullOnDelete();
            $table->foreignId($persona)->nullable()->constrained($referenciada)->nullOnDelete();
            $table->unsignedTinyInteger('estatus')->default(0);
            $table->string($carta)->nullable();
            $table->string('numero_registro')->nullable();
            $table->text('comentario_revision')->nullable();
            $table->timestamps();

            $table->index('diplomado_id', $indiceDiplomado);
            $table->index($persona, $indicePersona);
            $table->unique(['diplomado_id', $persona], $indiceUnico);
        });

        DB::statement(
            "insert into \"{$temporal}\" ".
            "(id, diplomado_id, {$persona}, estatus, {$carta}, numero_registro, comentario_revision, created_at, updated_at) ".
            "select id, diplomado_id, {$persona}, estatus, {$carta}, numero_registro, comentario_revision, created_at, updated_at ".
            "from \"{$tabla}\""
        );

        Schema::drop($tabla);
        Schema::rename($temporal, $tabla);

        $this->recrearIndiceSqlite($tabla, $indiceDiplomado, "{$tabla}_diplomado_id_foreign", ['diplomado_id']);
        $this->recrearIndiceSqlite($tabla, $indicePersona, "{$tabla}_{$persona}_foreign", [$persona]);
        $this->recrearIndiceSqlite(
            $tabla,
            $indiceUnico,
            "{$tabla}_diplomado_id_{$persona}_unique",
            ['diplomado_id', $persona],
            true
        );
    }

    private function quitarClaveForanea(string $tabla, string $clave): void
    {
        if (! $this->existeClaveForanea($tabla, $clave)) {
            return;
        }

        Schema::table($tabla, function (Blueprint $table) use ($clave) {
            $table->dropForeign($clave);
        });
    }

    private function existeClaveForanea(string $tabla, string $clave): bool
    {
        return DB::connection()->selectOne(
            "select constraint_name from information_schema.table_constraints where table_schema = database() and table_name = ? and constraint_name = ? and constraint_type = 'FOREIGN KEY' limit 1",
            [$tabla, $clave]
        ) !== null;
    }

    private function recrearIndiceSqlite(string $tabla, string $viejo, string $nuevo, array $columnas, bool $unico = false): void
    {
        $conexion = DB::connection();
        $conexion->statement('drop index "'.$viejo.'"');

        $lista = implode(', ', array_map(fn ($columna) => '"'.$columna.'"', $columnas));
        $tipo = $unico ? 'unique index' : 'index';

        $conexion->statement('create '.$tipo.' "'.$nuevo.'" on "'.$tabla.'" ('.$lista.')');
    }
};
