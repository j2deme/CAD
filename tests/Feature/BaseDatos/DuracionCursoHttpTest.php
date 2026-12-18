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
 * La duración de un curso es un entero entre 1 y 500 horas.
 *
 * Alta y edición deben rechazar el mismo conjunto de valores para evitar que
 * la edición acepte datos que la base declara como enteros.
 */
class DuracionCursoHttpTest extends TestCase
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

        $this->admin = $this->usuarioConRol(Role::ADMIN);
        $this->departamento = Departamento::create(['nombre' => 'Sistemas']);
        $this->periodo = Periodo::create(['periodo' => '2026-4', 'anio' => 2026, 'trimestre' => 4]);
        $this->instructor = Instructor::create(['user_id' => $this->admin->id, 'cvu' => 'CVU-DURACION']);
    }

    public function test_rechaza_tipo_de_curso_fuera_del_catalogo_aprobado(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN);

        $this->actingAs($admin)
            ->from(route('inicio'))
            ->post(route('cursos.store'), $this->datosCurso(['tipo' => 'Capacitación externa']))
            ->assertRedirect(route('inicio'))
            ->assertSessionHasErrors('tipo');

        $this->assertDatabaseCount('cursos', 0);
    }

    public function test_registra_un_curso_con_duracion_de_250_horas(): void
    {
        $this->actingAs($this->admin)
            ->post(route('cursos.store'), $this->datosCurso(['duracion' => 250]))
            ->assertRedirect();

        $this->assertDatabaseHas('cursos', [
            'numero_registro' => 'CUR-DUR-001',
            'duracion' => 250,
        ]);
    }

    public function test_registra_un_curso_en_el_limite_maximo(): void
    {
        $this->actingAs($this->admin)
            ->post(route('cursos.store'), $this->datosCurso(['duracion' => 500]))
            ->assertRedirect();

        $this->assertDatabaseHas('cursos', [
            'numero_registro' => 'CUR-DUR-001',
            'duracion' => 500,
        ]);
    }

    public function test_rechaza_una_duracion_mayor_a_500_al_crear(): void
    {
        $this->actingAs($this->admin)
            ->post(route('cursos.store'), $this->datosCurso(['duracion' => 501]))
            ->assertSessionHasErrors('duracion');

        $this->assertDatabaseMissing('cursos', ['numero_registro' => 'CUR-DUR-001']);
    }

    public function test_rechaza_una_duracion_menor_a_una_hora_al_crear(): void
    {
        $this->actingAs($this->admin)
            ->post(route('cursos.store'), $this->datosCurso(['duracion' => 0]))
            ->assertSessionHasErrors('duracion');

        $this->assertDatabaseMissing('cursos', ['numero_registro' => 'CUR-DUR-001']);
    }

    public function test_rechaza_una_duracion_no_numerica_al_crear(): void
    {
        $this->actingAs($this->admin)
            ->post(route('cursos.store'), $this->datosCurso(['duracion' => 'diez horas']))
            ->assertSessionHasErrors('duracion');

        $this->assertDatabaseMissing('cursos', ['numero_registro' => 'CUR-DUR-001']);
    }

    public function test_actualiza_la_duracion_de_un_curso_existente(): void
    {
        $curso = $this->cursoExistente(100);

        $this->actingAs($this->admin)
            ->put(route('cursos.update', $curso), $this->datosCurso(['duracion' => 180]))
            ->assertRedirect(route('cursos.show', $curso));

        $this->assertDatabaseHas('cursos', [
            'id' => $curso->id,
            'duracion' => 180,
        ]);
    }

    public function test_rechaza_una_duracion_mayor_a_500_al_editar(): void
    {
        $curso = $this->cursoExistente(180);

        $this->actingAs($this->admin)
            ->put(route('cursos.update', $curso), $this->datosCurso(['duracion' => 501]))
            ->assertSessionHasErrors('duracion');

        $this->assertDatabaseHas('cursos', [
            'id' => $curso->id,
            'duracion' => 180,
        ]);
    }

    public function test_rechaza_una_duracion_no_numerica_al_editar(): void
    {
        $curso = $this->cursoExistente(180);

        $this->actingAs($this->admin)
            ->put(route('cursos.update', $curso), $this->datosCurso(['duracion' => 'diez horas']))
            ->assertSessionHasErrors('duracion');

        $this->assertDatabaseHas('cursos', [
            'id' => $curso->id,
            'duracion' => 180,
        ]);
    }

    private function datosCurso(array $sobrescrituras = []): array
    {
        return array_merge([
            'nombre' => 'Curso con duración controlada',
            'fecha_inicio' => '2026-10-05',
            'fecha_final' => '2026-10-09',
            'objetivo' => 'Verificar la duración',
            'modalidad' => 'Presencial',
            'lugar' => 'Aula 5',
            'horario' => '09:00-11:00',
            'duracion' => 120,
            'numero_registro' => 'CUR-DUR-001',
            'periodo' => $this->periodo->id,
            'tipo' => 'Curso',
            'clase' => 'Docente',
            'departamento' => $this->departamento->id,
            'limite_participantes' => 20,
            'instructores' => [$this->instructor->id],
        ], $sobrescrituras);
    }

    private function cursoExistente(int $duracion): Curso
    {
        return Curso::create([
            'departamento_id' => $this->departamento->id,
            'nombre' => 'Curso existente',
            'fecha_inicio' => '2026-10-05',
            'fecha_termino' => '2026-10-09',
            'objetivo' => 'Verificar la duración',
            'modalidad' => 'Presencial',
            'lugar' => 'Aula 5',
            'horario' => '09:00-11:00',
            'duracion' => $duracion,
            'numero_registro' => 'CUR-DUR-002',
            'periodo_id' => $this->periodo->id,
            'tipo' => 'Curso',
            'clase' => 'Docente',
            'limite_participantes' => 20,
        ]);
    }

    private function usuarioConRol(string $nombreRol): User
    {
        $rol = Role::create(['nombre' => $nombreRol]);

        $usuario = User::forceCreate([
            'email' => 'duracion-'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);

        $usuario->roles()->attach($rol);

        return $usuario;
    }
}
