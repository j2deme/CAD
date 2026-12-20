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

class EstadoCalificacionesCursoHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_get_no_modifica_el_estado_de_calificaciones(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN, 'get-admin@example.test');
        $instructor = $this->usuarioConRol(Role::INSTRUCTOR, 'get-instructor@example.test');
        $curso = $this->curso();

        foreach (['cursos.calificaciones.entregar', 'cursos.calificaciones.devolver'] as $ruta) {
            $this->actingAs($admin)->get(route($ruta, $curso->id))->assertStatus(405);
        }
        $this->actingAs($instructor)->get(route('instructor.calificaciones.subir', $curso->id))->assertStatus(405);
        $this->assertSame(0, (int) $curso->fresh()->estado_calificacion);
    }

    public function test_el_ciclo_de_calificaciones_respeta_subida_entrega_y_devolucion(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN, 'admin-calificaciones@example.test');
        $instructorUser = $this->usuarioConRol(Role::INSTRUCTOR, 'instructor-calificaciones@example.test');
        $instructor = Instructor::create(['user_id' => $instructorUser->id]);
        $curso = $this->curso();
        $curso->instructores()->attach($instructor->id);

        $this->actingAs($admin)
            ->put(route('cursos.calificaciones.entregar', $curso->id))
            ->assertRedirect(route('cursos.show', $curso->id))
            ->assertSessionHas('error', 'Solo se pueden entregar calificaciones que el instructor ya subió.');
        $this->assertSame(0, (int) $curso->fresh()->estado_calificacion);

        $this->actingAs($instructorUser)
            ->put(route('instructor.calificaciones.subir', $curso->id))
            ->assertRedirect(route('instructor.cursos.show', $curso->id));
        $this->assertSame(1, (int) $curso->fresh()->estado_calificacion);

        $this->actingAs($admin)
            ->put(route('cursos.calificaciones.entregar', $curso->id))
            ->assertRedirect(route('cursos.show', $curso->id));
        $this->assertSame(2, (int) $curso->fresh()->estado_calificacion);

        $this->actingAs($admin)
            ->put(route('cursos.calificaciones.devolver', $curso->id))
            ->assertRedirect(route('cursos.show', $curso->id))
            ->assertSessionHas('error', 'Solo se pueden devolver calificaciones subidas por el instructor.');
        $this->assertSame(2, (int) $curso->fresh()->estado_calificacion);

        $curso->update(['estado_calificacion' => 1]);
        $this->actingAs($admin)
            ->put(route('cursos.calificaciones.devolver', $curso->id))
            ->assertRedirect(route('cursos.show', $curso->id));
        $this->assertSame(0, (int) $curso->fresh()->estado_calificacion);
    }

    private function usuarioConRol(string $rol, string $email): User
    {
        $usuario = User::forceCreate([
            'email' => $email,
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);
        $usuario->roles()->attach(Role::firstOrCreate(['nombre' => $rol])->id);

        return $usuario;
    }

    private function curso(): Curso
    {
        $departamento = Departamento::create(['nombre' => 'Departamento de calificaciones']);
        $periodo = Periodo::create(['periodo' => '2026-1', 'anio' => 2026, 'trimestre' => 1]);

        return Curso::create([
            'departamento_id' => $departamento->id,
            'nombre' => 'Curso de evaluación formativa',
            'fecha_inicio' => '2026-08-03',
            'fecha_termino' => '2026-08-07',
            'objetivo' => 'Aplicar evaluación formativa en el aula.',
            'modalidad' => 'Presencial',
            'lugar' => 'Aula de ejemplo',
            'horario' => '09:00-14:00',
            'duracion' => 25,
            'numero_registro' => 'EJ-2026/001',
            'periodo_id' => $periodo->id,
            'tipo' => 'Curso',
            'clase' => 'Docente',
            'limite_participantes' => 20,
            'estado_calificacion' => 0,
            'estatus' => 0,
        ]);
    }
}
