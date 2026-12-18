<?php

namespace Tests\Feature\BaseDatos;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\RegistroCapacitacionesExt;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Guardarraíl del vínculo entre capacitación externa y cuenta.
 *
 * Los registros nuevos usan user_id; los históricos sin vínculo se resuelven
 * por correo para no perder acceso.
 */
class CapacitacionExternaUsuarioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    public function test_la_columna_user_id_existe(): void
    {
        $this->assertTrue(Schema::hasColumn('capacitaciones_externas', 'user_id'));
    }

    public function test_registrar_guarda_el_vinculo_con_la_cuenta(): void
    {
        $usuario = $this->usuario();

        $response = $this->actingAs($usuario)->post(route('externa.registros.store'), [
            'nombre' => 'Registro',
            'apellido_paterno' => 'Externo',
            'apellido_materno' => 'Prueba',
            'tipo_capacitacion' => 'mooc',
            'nombre_capacitacion' => 'Capacitación de prueba',
            'anio' => 2026,
            'organismo' => 'Organismo',
            'horas' => 40,
            'evidencia' => UploadedFile::fake()->create('evidencia.pdf', 100, 'application/pdf'),
            'fecha_inicio' => '2026-01-10',
            'fecha_termino' => '2026-02-10',
        ]);

        $response->assertRedirect(route('externa.registros.index'));

        $registro = RegistroCapacitacionesExt::firstOrFail();

        $this->assertSame($usuario->id, (int) $registro->user_id);
        $this->assertSame($usuario->email, $registro->correo);
    }

    public function test_mis_capacitaciones_solo_muestra_las_propias(): void
    {
        $propia = $this->usuario('propia@example.test');
        $ajena = $this->usuario('ajena@example.test');

        $registroPropio = $this->registro($propia, 'Propia');
        $registroAjeno = $this->registro($ajena, 'Ajena');
        $registroHeredado = $this->registroHeredado($propia->email, 'Heredada');

        $response = $this->actingAs($propia)->get(route('externa.registros.propios.index'));

        $response->assertViewHas('capacitaciones', function ($pagina) use ($registroPropio, $registroAjeno, $registroHeredado) {
            $ids = $pagina->pluck('id')->all();

            return in_array($registroPropio->id, $ids, true)
                && in_array($registroHeredado->id, $ids, true)
                && ! in_array($registroAjeno->id, $ids, true);
        });
    }

    public function test_el_propietario_puede_eliminar_su_registro(): void
    {
        $usuario = $this->usuario();
        $registro = $this->registro($usuario, 'Eliminable');

        $response = $this->actingAs($usuario)->delete(route('externa.registros.destroy', $registro->id));

        $response->assertRedirect();
        $this->assertNull(RegistroCapacitacionesExt::find($registro->id));
    }

    public function test_otra_cuenta_no_puede_eliminar_un_registro_ajeno(): void
    {
        $propietario = $this->usuario('dueno@example.test');
        $intruso = $this->usuario('intruso@example.test');
        $registro = $this->registro($propietario, 'Ajena');

        $this->actingAs($intruso)
            ->delete(route('externa.registros.destroy', $registro->id))
            ->assertStatus(403);

        $this->assertNotNull(RegistroCapacitacionesExt::find($registro->id));
    }

    public function test_un_registro_heredado_sigue_resolviendose_por_correo(): void
    {
        $usuario = $this->usuario('heredado@example.test');
        $registro = $this->registroHeredado($usuario->email, 'Sin vínculo');

        $this->actingAs($usuario)
            ->delete(route('externa.registros.destroy', $registro->id))
            ->assertRedirect();

        $this->assertNull(RegistroCapacitacionesExt::find($registro->id));
    }

    public function test_una_capacitacion_externa_validada_no_puede_rechazarse_ni_cambiar_su_folio(): void
    {
        $admin = $this->usuario('admin-externa@example.test');
        $admin->roles()->attach(Role::firstOrCreate(['nombre' => Role::ADMIN])->id);
        $propietario = $this->usuario('propietario-externa@example.test');
        $registro = $this->registro($propietario, 'Registro validado');
        DB::table('capacitaciones_externas')->where('id', $registro->id)->update([
            'estado' => RegistroCapacitacionesExt::ESTADO_VALIDADO,
            'folio' => 'TNM-169-09-2025/001',
        ]);

        $this->actingAs($admin)
            ->post(route('externa.registros.actualizar_datos', $registro->id), [
                'accion' => 'rechazar',
                'comentario' => 'No debe reemplazar la decisión final.',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', 'Una capacitación ya revisada no puede cambiar de estado ni recibir otro folio.');

        $this->assertDatabaseHas('capacitaciones_externas', [
            'id' => $registro->id,
            'estado' => RegistroCapacitacionesExt::ESTADO_VALIDADO,
            'folio' => 'TNM-169-09-2025/001',
        ]);
    }

    public function test_la_migracion_rellena_user_id_por_correo_y_se_puede_revertir(): void
    {
        $usuario = $this->usuario('backfill@example.test');
        $registro = $this->registro($usuario, 'Para rellenar');

        DB::table('capacitaciones_externas')
            ->where('id', $registro->id)
            ->update(['user_id' => null]);

        $migracion = require database_path('migrations/2026_12_09_000200_add_user_id_to_capacitaciones_externas.php');
        $migracion->down();

        $this->assertFalse(Schema::hasColumn('capacitaciones_externas', 'user_id'));

        $migracion->up();

        $this->assertTrue(Schema::hasColumn('capacitaciones_externas', 'user_id'));
        $this->assertSame(
            $usuario->id,
            (int) DB::table('capacitaciones_externas')->where('id', $registro->id)->value('user_id')
        );
    }

    private function usuario(?string $email = null): User
    {
        return User::forceCreate([
            'email' => $email ?? 'externa-'.uniqid().'@example.test',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => 1,
        ]);
    }

    private function registro(User $usuario, string $nombreCapacitacion): RegistroCapacitacionesExt
    {
        return RegistroCapacitacionesExt::create([
            'user_id' => $usuario->id,
            'correo' => $usuario->email,
            'nombre' => 'Registro',
            'apellido_paterno' => 'Externo',
            'tipo_capacitacion' => 'mooc',
            'nombre_capacitacion' => $nombreCapacitacion,
            'anio' => 2026,
            'organismo' => 'Organismo',
            'horas' => 40,
            'evidencia' => 'evidencias/demo.pdf',
            'fecha_inicio' => '2026-01-10',
            'fecha_termino' => '2026-02-10',
            'estado' => RegistroCapacitacionesExt::ESTADO_PENDIENTE,
        ]);
    }

    private function registroHeredado(string $correo, string $nombreCapacitacion): RegistroCapacitacionesExt
    {
        $registro = $this->registro(
            $this->usuario('temporal-'.uniqid().'@example.test'),
            $nombreCapacitacion
        );

        DB::table('capacitaciones_externas')
            ->where('id', $registro->id)
            ->update(['user_id' => null, 'correo' => $correo]);

        return $registro->refresh();
    }
}
