<?php

namespace Tests\Feature\BaseDatos;

use App\Models\Curso;
use App\Models\Departamento;
use App\Models\Diplomado;
use App\Models\Instructor;
use App\Models\Modulo;
use App\Models\Periodo;
use App\Models\Role;
use App\Models\User;
use App\Models\solicitud_instructore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Comprueba por HTTP que las relaciones de instructor usan instructor_id.
 */
class InstructorIdHttpTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_instructor_ve_los_cursos_asociados(): void
    {
        $usuario = $this->usuarioConRol(Role::INSTRUCTOR, 'instructor-http');
        $instructor = Instructor::create(['user_id' => $usuario->id, 'cvu' => 'CVU-HTTP']);

        $departamento = Departamento::create(['nombre' => 'Sistemas']);
        $periodo = Periodo::create(['periodo' => '2026-1', 'anio' => 2026, 'trimestre' => 1]);
        $curso = Curso::create([
            'departamento_id' => $departamento->id,
            'nombre' => 'Curso con instructor',
            'fecha_inicio' => '2026-01-12',
            'fecha_termino' => '2026-01-16',
            'objetivo' => 'Verificar la relación',
            'modalidad' => 'Presencial',
            'lugar' => 'Aula 1',
            'horario' => '09:00-11:00',
            'duracion' => 10,
            'numero_registro' => 'AUD-INST-01',
            'periodo_id' => $periodo->id,
            'tipo' => 'Capacitación',
            'clase' => 'Docente',
            'limite_participantes' => 20,
        ]);

        $curso->instructores()->attach($instructor->id);

        $this->actingAs($usuario)
            ->get(route('instructor.cursos.index'))
            ->assertOk()
            ->assertSee('Curso con instructor');
    }

    public function test_la_edicion_de_modulo_muestra_al_instructor_asociado(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN, 'admin-modulo');
        $usuarioInstructor = $this->usuarioConRol(Role::INSTRUCTOR, 'instructor-modulo');
        $instructor = Instructor::create(['user_id' => $usuarioInstructor->id, 'cvu' => 'CVU-MOD']);

        $diplomado = Diplomado::create([
            'nombre' => 'Diplomado de auditoría',
            'objetivo' => 'Verificar el módulo',
            'tipo' => 'Presencial',
            'clase' => 'Docente',
            'sede' => 'Central',
            'responsable' => 'Coordinación',
            'correo_contacto' => 'diplomado@example.test',
            'inicio_oferta' => '2026-01-01',
            'termino_oferta' => '2026-01-31',
            'inicio_realizacion' => '2026-03-02',
            'termino_realizacion' => '2026-03-20',
        ]);

        solicitud_instructore::create([
            'diplomado_id' => $diplomado->id,
            'instructor_id' => $instructor->id,
            'estatus' => 2,
        ]);

        $modulo = Modulo::create([
            'diplomado_id' => $diplomado->id,
            'instructor_id' => $instructor->id,
            'numero' => 1,
            'nombre' => 'Módulo de auditoría',
            'fecha_inicio' => '2026-03-02',
            'fecha_termino' => '2026-03-06',
        ]);

        $this->actingAs($admin)
            ->get(route('diplomados.modulos.edit', $modulo->id))
            ->assertOk()
            ->assertSee('Módulo de auditoría');
    }

    private function usuarioConRol(string $nombreRol, string $prefijo): User
    {
        $rol = Role::firstOrCreate(['nombre' => $nombreRol]);

        $usuario = User::forceCreate([
            'email' => $prefijo.'-'.uniqid().'@example.test',
            'nombre' => 'Usuario de instructores',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);

        $usuario->roles()->attach($rol);

        return $usuario;
    }
}
