<?php

namespace Tests\Feature\BaseDatos;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EstadoCuentaHistorialTest extends TestCase
{
    use RefreshDatabase;

    public function test_cuenta_creada_inactiva_conserva_su_estado_en_historial(): void
    {
        $usuario = User::factory()->create(['tipo' => 2, 'estatus' => false]);

        $this->assertDatabaseHas('historial_usuarios', [
            'user_id' => $usuario->id,
            'tipo' => 2,
            'estatus' => 0,
            'fecha_fin' => null,
        ]);
    }

    public function test_desactivar_cuenta_cierra_el_historial_y_conserva_sus_datos(): void
    {
        $usuario = User::factory()->create(['tipo' => 1, 'estatus' => true]);
        $usuario->update(['estatus' => false]);

        $this->assertDatabaseHas('users', ['id' => $usuario->id, 'estatus' => 0]);
        $this->assertDatabaseHas('historial_usuarios', [
            'user_id' => $usuario->id, 'tipo' => 1, 'estatus' => 0, 'fecha_fin' => null,
        ]);
        $this->assertNotNull($usuario->datoGeneral()->first());
        $this->assertSame(1, \DB::table('historial_usuarios')
            ->where('user_id', $usuario->id)->whereNotNull('fecha_fin')->count());
    }
}
