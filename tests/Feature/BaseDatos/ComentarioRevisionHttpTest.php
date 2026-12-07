<?php

namespace Tests\Feature\BaseDatos;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\RegistroCapacitacionesExt;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Comprueba por HTTP que la revisión guarda y muestra el comentario.
 */
class ComentarioRevisionHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_guardar_un_comentario_de_revision(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN);
        $capacitacion = $this->capacitacionPendiente();

        $this->actingAs($admin)
            ->post(route('externa.registros.actualizar_datos', $capacitacion->id), [
                'accion' => 'comentario',
                'comentario' => 'Falta evidencia legible.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('registrocapacitacionesext', [
            'id' => $capacitacion->id,
            'comentario_revision' => 'Falta evidencia legible.',
            'estado' => RegistroCapacitacionesExt::ESTADO_PENDIENTE,
        ]);

        $this->actingAs($admin)
            ->get(route('externa.registros.index'))
            ->assertOk()
            ->assertSee('Falta evidencia legible.');
    }

    public function test_rechazar_conserva_el_comentario_y_limpia_el_folio(): void
    {
        $admin = $this->usuarioConRol(Role::ADMIN);
        $capacitacion = $this->capacitacionPendiente(['folio' => 'TNM-169-09-2026/004']);

        $this->actingAs($admin)
            ->post(route('externa.registros.actualizar_datos', $capacitacion->id), [
                'accion' => 'rechazar',
                'comentario' => 'Documento ilegible.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('registrocapacitacionesext', [
            'id' => $capacitacion->id,
            'comentario_revision' => 'Documento ilegible.',
            'estado' => RegistroCapacitacionesExt::ESTADO_RECHAZADO,
            'folio' => null,
        ]);
    }

    private function capacitacionPendiente(array $extra = []): RegistroCapacitacionesExt
    {
        return RegistroCapacitacionesExt::create(array_merge([
            'correo' => 'externa-'.uniqid().'@example.test',
            'nombre' => 'Persona de prueba',
            'apellido_paterno' => 'Externa',
            'tipo_capacitacion' => 'mooc',
            'nombre_capacitacion' => 'Capacitación de auditoría',
            'anio' => 2026,
            'organismo' => 'TecNM',
            'horas' => 40,
            'evidencia' => 'evidencias/auditoria.pdf',
            'fecha_inicio' => '2026-02-01',
            'fecha_termino' => '2026-02-28',
            'estado' => RegistroCapacitacionesExt::ESTADO_PENDIENTE,
        ], $extra));
    }

    private function usuarioConRol(string $nombreRol): User
    {
        $rol = Role::create(['nombre' => $nombreRol]);

        $usuario = User::forceCreate([
            'email' => 'comentario-'.uniqid().'@example.test',
            'nombre' => 'Usuario de comentarios',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);

        $usuario->roles()->attach($rol);

        return $usuario;
    }
}
