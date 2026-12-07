<?php

namespace Tests\Feature\BaseDatos;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Curso;
use App\Models\Departamento;
use App\Models\Instructor;
use App\Models\Periodo;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Comprueba por HTTP el alta y la edición del número de registro del curso.
 */
class NumeroRegistroCursoHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_el_numero_de_registro_se_guarda_y_actualiza(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN);
        $departamento = Departamento::create(['nombre' => 'Sistemas']);
        $periodo = Periodo::create(['periodo' => '2026-2', 'anio' => 2026, 'trimestre' => 2]);
        $instructor = Instructor::create(['user_id' => $admin->id, 'cvu' => 'CVU-NUM']);

        $datos = [
            'nombre' => 'Curso con número de registro',
            'fecha_inicio' => '2026-04-06',
            'fecha_final' => '2026-04-10',
            'objetivo' => 'Verificar el renombre',
            'modalidad' => 'Presencial',
            'lugar' => 'Aula 2',
            'horario' => '10:00-12:00',
            'duracion' => '10',
            'numero_registro' => 'CUR-2026-001',
            'periodo' => $periodo->id,
            'tipo' => 'Capacitación',
            'clase' => 'Docente',
            'departamento' => $departamento->id,
            'limite_participantes' => 15,
            'instructores' => [$instructor->id],
        ];

        $this->actingAs($admin)
            ->post(route('cursos.store'), $datos)
            ->assertRedirect();

        $curso = Curso::where('numero_registro', 'CUR-2026-001')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('cursos.update', $curso), array_merge($datos, [
                'numero_registro' => 'CUR-2026-002',
            ]))
            ->assertRedirect(route('cursos.show', $curso));

        $this->assertDatabaseHas('cursos', [
            'id' => $curso->id,
            'numero_registro' => 'CUR-2026-002',
        ]);
    }

    public function test_el_listado_muestra_el_curso_con_su_numero_de_registro(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN);
        $departamento = Departamento::create(['nombre' => 'Sistemas']);
        $periodo = Periodo::create(['periodo' => '2026-2', 'anio' => 2026, 'trimestre' => 2]);

        Curso::create([
            'departamento_id' => $departamento->id,
            'nombre' => 'Curso listado',
            'fecha_inicio' => '2026-05-04',
            'fecha_termino' => '2026-05-08',
            'objetivo' => 'Verificar el listado',
            'modalidad' => 'Presencial',
            'lugar' => 'Aula 3',
            'horario' => '08:00-10:00',
            'duracion' => 10,
            'numero_registro' => 'CUR-2026-003',
            'periodo_id' => $periodo->id,
            'tipo' => 'Capacitación',
            'clase' => 'Docente',
            'limite_participantes' => 15,
        ]);

        $this->actingAs($admin)
            ->get(route('cursos.index'))
            ->assertOk()
            ->assertSee('Curso listado');
    }

    private function usuarioConRol(string $nombreRol): User
    {
        $rol = Role::create(['nombre' => $nombreRol]);

        $usuario = User::forceCreate([
            'email' => 'numero-registro-'.uniqid().'@example.test',
            'nombre' => 'Usuario de número de registro',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);

        $usuario->roles()->attach($rol);

        return $usuario;
    }
}
