<?php

namespace Tests\Feature\BaseDatos;

use App\Models\Curso;
use App\Models\Departamento;
use App\Models\Periodo;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Comprueba por HTTP que las fechas renombradas llegan a las vistas y al PDF.
 */
class FechasCursoHttpTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_fechas_del_curso_se_muestran_y_se_exportan(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN);
        $departamento = Departamento::create(['nombre' => 'Sistemas']);
        $periodo = Periodo::create([
            'periodo' => '2026-1',
            'anio' => 2026,
            'trimestre' => 1,
        ]);

        $curso = Curso::create([
            'departamento_id' => $departamento->id,
            'nombre' => 'Curso de auditoría de fechas',
            'fecha_inicio' => '2026-01-12',
            'fecha_termino' => '2026-01-16',
            'objetivo' => 'Verificar el renombre',
            'modalidad' => 'Presencial',
            'lugar' => 'Aula 1',
            'horario' => '09:00-11:00',
            'duracion' => 10,
            'numero_registro' => 'AUD-2026-01',
            'periodo_id' => $periodo->id,
            'tipo' => 'Capacitación',
            'clase' => 'Docente',
            'limite_participantes' => 20,
        ]);

        $this->actingAs($admin)
            ->get(route('cursos.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('cursos.show', $curso))
            ->assertOk()
            ->assertSee('2026-01-12')
            ->assertSee('2026-01-16');

        $respuestaPdf = $this->actingAs($admin)->get(route('cursos.pdf', $curso->id));

        $respuestaPdf->assertOk();
        $this->assertStringContainsString(
            'application/pdf',
            (string) $respuestaPdf->headers->get('content-type')
        );
    }

    private function usuarioConRol(string $nombreRol): User
    {
        $rol = Role::create(['nombre' => $nombreRol]);

        $usuario = User::forceCreate([
            'email' => 'fechas-'.uniqid().'@example.test',
            'nombre' => 'Usuario de fechas',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);

        $usuario->roles()->attach($rol);

        return $usuario;
    }
}
