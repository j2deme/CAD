<?php

namespace Tests\Feature\BaseDatos;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Curso;
use App\Models\Departamento;
use App\Models\Instructor;
use App\Models\Periodo;
use App\Models\Role;
use App\Models\SolicitudCurso;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Guardarraíl del vínculo entre una solicitud DNC y el curso que la atiende.
 *
 * La solicitud solo se marca como aceptada cuando el curso se guarda en la
 * misma transacción; el vínculo es único y puede revertirse sin borrar cursos
 * ni solicitudes.
 */
class RelacionCursoSolicitudHttpTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Departamento $departamento;
    private Periodo $periodo;
    private Instructor $instructor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(VerifyCsrfToken::class);

        $this->admin = $this->usuarioConRol(Role::ADMIN, 'admin-curso-dnc');
        $this->departamento = Departamento::create(['nombre' => 'Sistemas']);
        $this->periodo = Periodo::create(['periodo' => '2026-4', 'anio' => 2026, 'trimestre' => 4]);
        $this->instructor = Instructor::create([
            'user_id' => $this->usuarioConRol(Role::INSTRUCTOR, 'instructor-curso-dnc')->id,
            'cvu' => 'CVU-DNC',
        ]);
    }

    public function test_registrar_un_curso_desde_dnc_vincula_y_acepta_la_solicitud(): void
    {
        $solicitud = $this->solicitud();

        $this->actingAs($this->admin)
            ->post(route('cursos.store'), $this->datosCurso(['dncId' => $solicitud->id]))
            ->assertRedirect();

        $curso = Curso::where('solicitud_curso_id', $solicitud->id)->firstOrFail();

        $this->assertDatabaseHas('solicitudes_curso', ['id' => $solicitud->id, 'estatus' => 2]);
        $this->assertDatabaseHas('curso_instructor', [
            'curso_id' => $curso->id,
            'instructor_id' => $this->instructor->id,
        ]);
        $this->assertTrue($curso->solicitudCurso->is($solicitud));
        $this->assertTrue($solicitud->fresh()->curso->is($curso));
    }

    public function test_una_solicitud_dnc_no_puede_atenderse_con_un_segundo_curso(): void
    {
        $solicitud = $this->solicitud();

        $this->actingAs($this->admin)
            ->post(route('cursos.store'), $this->datosCurso(['dncId' => $solicitud->id]))
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->from(route('cursos.create', $solicitud))
            ->post(route('cursos.store'), $this->datosCurso([
                'dncId' => $solicitud->id,
                'numero_registro' => 'CUR-DNC-002',
            ]))
            ->assertRedirect(route('cursos.create', $solicitud))
            ->assertSessionHasErrors('dncId');

        $this->assertDatabaseCount('cursos', 1);
        $this->assertSame(2, (int) $solicitud->fresh()->estatus);
    }

    public function test_la_base_rechaza_dos_cursos_con_la_misma_solicitud(): void
    {
        $solicitud = $this->solicitud();
        $this->cursoConDatos(['solicitud_curso_id' => $solicitud->id]);

        $this->expectException(QueryException::class);
        $this->cursoConDatos([
            'solicitud_curso_id' => $solicitud->id,
            'numero_registro' => 'CUR-DNC-DUP',
        ]);
    }

    public function test_no_se_registra_un_curso_desde_una_solicitud_ya_negada(): void
    {
        $solicitud = $this->solicitud();
        $solicitud->estatus = 1;
        $solicitud->save();

        $this->actingAs($this->admin)
            ->from(route('cursos.create', $solicitud))
            ->post(route('cursos.store'), $this->datosCurso(['dncId' => $solicitud->id]))
            ->assertRedirect(route('cursos.create', $solicitud))
            ->assertSessionHasErrors('dncId');

        $this->assertDatabaseCount('cursos', 0);
        $this->assertSame(1, (int) $solicitud->fresh()->estatus);
    }

    public function test_no_se_registra_un_curso_desde_una_solicitud_archivada(): void
    {
        $solicitud = $this->solicitud();
        $solicitud->delete();

        $this->actingAs($this->admin)
            ->from(route('inicio'))
            ->post(route('cursos.store'), $this->datosCurso(['dncId' => $solicitud->id]))
            ->assertRedirect(route('inicio'))
            ->assertSessionHasErrors('dncId');

        $this->assertDatabaseCount('cursos', 0);
    }

    public function test_un_fallo_al_aceptar_la_solicitud_revierte_curso_e_instructores(): void
    {
        $this->withoutExceptionHandling();
        $solicitud = $this->solicitud();

        DB::unprepared(
            "CREATE TRIGGER fallo_solicitud_update BEFORE UPDATE ON solicitudes_curso
             BEGIN SELECT RAISE(ABORT, 'fallo simulado'); END"
        );

        try {
            $this->actingAs($this->admin)
                ->post(route('cursos.store'), $this->datosCurso(['dncId' => $solicitud->id]));
            $this->fail('La transacción debió fallar al actualizar la solicitud.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('fallo simulado', $exception->getMessage());
        } finally {
            DB::unprepared('DROP TRIGGER IF EXISTS fallo_solicitud_update');
        }

        $this->assertDatabaseCount('cursos', 0);
        $this->assertDatabaseCount('curso_instructor', 0);
        $this->assertSame(0, (int) $solicitud->fresh()->estatus);
    }

    public function test_negar_solo_cambia_una_solicitud_pendiente_una_vez(): void
    {
        $solicitud = $this->solicitud();

        $this->actingAs($this->admin)
            ->put(route('solicitudes.negar', $solicitud))
            ->assertRedirect(route('solicitudes.index'));
        $this->assertSame(1, (int) $solicitud->fresh()->estatus);

        $this->actingAs($this->admin)
            ->put(route('solicitudes.negar', $solicitud))
            ->assertRedirect(route('solicitudes.index'))
            ->assertSessionHas('error');
        $this->assertSame(1, (int) $solicitud->fresh()->estatus);
    }

    public function test_no_se_puede_negar_una_solicitud_aceptada_con_curso(): void
    {
        $solicitud = $this->solicitud();

        $this->actingAs($this->admin)
            ->post(route('cursos.store'), $this->datosCurso(['dncId' => $solicitud->id]))
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->put(route('solicitudes.negar', $solicitud))
            ->assertRedirect(route('solicitudes.index'))
            ->assertSessionHas('error');

        $this->assertSame(2, (int) $solicitud->fresh()->estatus);
        $this->assertDatabaseCount('cursos', 1);
    }

    public function test_eliminar_la_solicitud_no_elimina_el_curso_que_la_atendio(): void
    {
        $solicitud = $this->solicitud();

        $this->actingAs($this->admin)
            ->post(route('cursos.store'), $this->datosCurso(['dncId' => $solicitud->id]))
            ->assertRedirect();

        $curso = Curso::where('solicitud_curso_id', $solicitud->id)->firstOrFail();
        $solicitud->forceDelete();

        $this->assertDatabaseMissing('solicitudes_curso', ['id' => $solicitud->id]);
        $this->assertDatabaseHas('cursos', [
            'id' => $curso->id,
            'nombre' => 'Curso atendido desde DNC',
        ]);
    }

    public function test_la_migracion_del_vinculo_es_reversible_y_conserva_ambos_registros(): void
    {
        $solicitud = $this->solicitud();

        $this->actingAs($this->admin)
            ->post(route('cursos.store'), $this->datosCurso(['dncId' => $solicitud->id]))
            ->assertRedirect();

        $curso = Curso::where('solicitud_curso_id', $solicitud->id)->firstOrFail();
        $migracion = require database_path('migrations/2026_12_19_000000_add_solicitud_curso_id_to_cursos.php');

        $migracion->down();

        $this->assertFalse(Schema::hasColumn('cursos', 'solicitud_curso_id'));
        $this->assertDatabaseHas('cursos', ['id' => $curso->id, 'nombre' => 'Curso atendido desde DNC']);
        $this->assertDatabaseHas('solicitudes_curso', ['id' => $solicitud->id, 'estatus' => 2]);

        $migracion->up();

        $this->assertTrue(Schema::hasColumn('cursos', 'solicitud_curso_id'));
        $indice = DB::selectOne(
            "select name from sqlite_master where type = 'index' and tbl_name = 'cursos' and name = 'cursos_solicitud_curso_id_unique'"
        );
        $this->assertNotNull($indice, 'El índice único del vínculo no se recreó.');
        $this->assertDatabaseHas('cursos', ['id' => $curso->id, 'solicitud_curso_id' => null]);
    }

    private function solicitud(): SolicitudCurso
    {
        return SolicitudCurso::create([
            'user_id' => $this->admin->id,
            'departamento_id' => $this->departamento->id,
            'nombre' => 'Curso atendido desde DNC',
            'prioridad' => 'Alta',
            'objetivo' => 'Atender la necesidad de capacitación',
            'instructor_propuesto' => 'Instructor propuesto',
            'contacto_propuesto' => 'propuesto@example.test',
            'num_participantes' => 20,
            'origen' => 'Interno',
            'requerimientos' => 'Aula con proyector',
        ]);
    }

    private function datosCurso(array $sobrescrituras = []): array
    {
        return array_merge([
            'nombre' => 'Curso atendido desde DNC',
            'fecha_inicio' => '2026-10-05',
            'fecha_final' => '2026-10-09',
            'objetivo' => 'Atender la necesidad de capacitación',
            'modalidad' => 'Presencial',
            'lugar' => 'Aula 5',
            'horario' => '09:00-11:00',
            'duracion' => 40,
            'numero_registro' => 'CUR-DNC-001',
            'periodo' => $this->periodo->id,
            'tipo' => 'Curso',
            'clase' => 'Docente',
            'departamento' => $this->departamento->id,
            'limite_participantes' => 20,
            'instructores' => [$this->instructor->id],
        ], $sobrescrituras);
    }

    private function cursoConDatos(array $sobrescrituras = []): Curso
    {
        return Curso::create(array_merge([
            'departamento_id' => $this->departamento->id,
            'nombre' => 'Curso con vínculo',
            'fecha_inicio' => '2026-10-05',
            'fecha_termino' => '2026-10-09',
            'objetivo' => 'Verificar unicidad',
            'modalidad' => 'Presencial',
            'lugar' => 'Aula 5',
            'horario' => '09:00-11:00',
            'duracion' => 40,
            'numero_registro' => 'CUR-DNC-UNO',
            'periodo_id' => $this->periodo->id,
            'tipo' => 'Curso',
            'clase' => 'Docente',
            'limite_participantes' => 20,
        ], $sobrescrituras));
    }

    private function usuarioConRol(string $nombreRol, string $prefijo): User
    {
        $rol = Role::firstOrCreate(['nombre' => $nombreRol]);

        $usuario = User::forceCreate([
            'email' => $prefijo.'-'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);

        $usuario->roles()->attach($rol);

        return $usuario;
    }
}
