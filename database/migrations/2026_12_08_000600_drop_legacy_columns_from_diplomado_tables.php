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
        foreach (self::TABLAS as $tabla => $config) {
            if (DB::connection()->getDriverName() === 'sqlite') {
                $this->reconstruirSqliteFinal($tabla, $config);

                continue;
            }

            Schema::table($tabla, function (Blueprint $table) {
                $table->dropForeign(['curso_id']);
                $table->dropForeign(['user_id']);
            });

            Schema::table($tabla, function (Blueprint $table) {
                $table->dropColumn(['curso_id', 'user_id', 'status']);
            });

            Schema::table($tabla, function (Blueprint $table) {
                $table->renameColumn('comentarios', 'comentario_revision');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLAS as $tabla => $config) {
            if (DB::connection()->getDriverName() === 'sqlite') {
                $this->reconstruirSqliteLegado($tabla, $config);

                continue;
            }

            Schema::table($tabla, function (Blueprint $table) {
                $table->renameColumn('comentario_revision', 'comentarios');
            });

            Schema::table($tabla, function (Blueprint $table) {
                $table->string('status')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('curso_id')->nullable()->constrained('cursos')->nullOnDelete();
            });
        }
    }

    /**
     * SQLite no permite eliminar columnas con claves foráneas ni renombrarlas
     * dentro de una tabla con índices. Se reconstruye la tabla conservando los
     * datos y las relaciones vigentes.
     */
    private function reconstruirSqliteFinal(string $tabla, array $config): void
    {
        $temporal = $tabla.'_nueva';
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
            "select id, diplomado_id, {$persona}, estatus, {$carta}, numero_registro, comentarios, created_at, updated_at ".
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

    private function reconstruirSqliteLegado(string $tabla, array $config): void
    {
        $temporal = $tabla.'_legado';
        $persona = $config['persona'];
        $referenciada = $config['referenciada'];
        $carta = $config['carta'];

        $indiceDiplomado = "{$temporal}_diplomado_id_index";
        $indicePersona = "{$temporal}_{$persona}_index";
        $indiceUsuario = "{$temporal}_user_id_index";
        $indiceCurso = "{$temporal}_curso_id_index";
        $indiceUnico = "{$temporal}_diplomado_id_{$persona}_unique";

        Schema::dropIfExists($temporal);

        Schema::create($temporal, function (Blueprint $table) use ($persona, $referenciada, $carta, $indiceDiplomado, $indicePersona, $indiceUsuario, $indiceCurso, $indiceUnico) {
            $table->id();
            $table->foreignId('diplomado_id')->nullable()->constrained('diplomados')->nullOnDelete();
            $table->foreignId($persona)->nullable()->constrained($referenciada)->nullOnDelete();
            $table->unsignedTinyInteger('estatus')->default(0);
            $table->string($carta)->nullable();
            $table->string('numero_registro')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('curso_id')->nullable()->constrained('cursos')->nullOnDelete();
            $table->string('status')->nullable();
            $table->text('comentarios')->nullable();
            $table->timestamps();

            $table->index('diplomado_id', $indiceDiplomado);
            $table->index($persona, $indicePersona);
            $table->index('user_id', $indiceUsuario);
            $table->index('curso_id', $indiceCurso);
            $table->unique(['diplomado_id', $persona], $indiceUnico);
        });

        DB::statement(
            "insert into \"{$temporal}\" ".
            "(id, diplomado_id, {$persona}, estatus, {$carta}, numero_registro, user_id, curso_id, status, comentarios, created_at, updated_at) ".
            "select id, diplomado_id, {$persona}, estatus, {$carta}, numero_registro, NULL, NULL, NULL, comentario_revision, created_at, updated_at ".
            "from \"{$tabla}\""
        );

        Schema::drop($tabla);
        Schema::rename($temporal, $tabla);

        $this->recrearIndiceSqlite($tabla, $indiceDiplomado, "{$tabla}_diplomado_id_foreign", ['diplomado_id']);
        $this->recrearIndiceSqlite($tabla, $indicePersona, "{$tabla}_{$persona}_foreign", [$persona]);
        $this->recrearIndiceSqlite($tabla, $indiceUsuario, "{$tabla}_user_id_foreign", ['user_id']);
        $this->recrearIndiceSqlite($tabla, $indiceCurso, "{$tabla}_curso_id_foreign", ['curso_id']);
        $this->recrearIndiceSqlite(
            $tabla,
            $indiceUnico,
            "{$tabla}_diplomado_id_{$persona}_unique",
            ['diplomado_id', $persona],
            true
        );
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
