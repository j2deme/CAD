<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Una cuenta inactiva no recupera el acceso por otras puertas de autenticación
 * y conserva su cuenta e historial mientras siga desactivada.
 */
class CuentaInactivaTest extends TestCase
{
    use RefreshDatabase;

    public function test_cuenta_inactiva_no_recupera_acceso_al_restablecer_su_contrasena(): void
    {
        Notification::fake();

        $usuario = User::factory()->create(['estatus' => false]);

        $this->post('/forgot-password', ['email' => $usuario->email]);

        Notification::assertSentTo($usuario, ResetPassword::class, function ($notification) use ($usuario) {
            $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $usuario->email,
                'password' => 'Nueva-clave-2026',
                'password_confirmation' => 'Nueva-clave-2026',
            ])->assertSessionHasNoErrors();

            return true;
        });

        $this->post('/login', [
            'email' => $usuario->email,
            'password' => 'Nueva-clave-2026',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(0, (int) $usuario->fresh()->estatus);
        $this->assertDatabaseHas('users', ['id' => $usuario->id]);
    }

    public function test_cuenta_inactiva_con_sesion_no_accede_a_verificacion_ni_confirmacion(): void
    {
        $usuario = User::factory()->create(['estatus' => true, 'email_verified_at' => null]);
        $usuario->update(['estatus' => false]);

        $this->actingAs($usuario)->get(route('verification.notice'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($usuario->fresh())->get(route('password.confirm'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_cuenta_inactiva_no_puede_verificar_su_correo_con_enlace_firmado(): void
    {
        $usuario = User::factory()->create(['estatus' => false, 'email_verified_at' => null]);

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $usuario->id, 'hash' => sha1($usuario->email)]
        );

        $this->actingAs($usuario)->get($url)->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertFalse($usuario->fresh()->hasVerifiedEmail());
    }

    public function test_el_token_api_se_bloquea_al_desactivar_la_cuenta_y_se_libera_al_reactivarla(): void
    {
        $usuario = User::factory()->create(['estatus' => true]);
        $token = $usuario->createToken('prueba-activa')->plainTextToken;

        $this->withToken($token)->getJson('/api/user')->assertOk();

        $usuario->update(['estatus' => false]);
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/user')->assertForbidden();

        $usuario->update(['estatus' => true]);
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/user')->assertOk();
    }
}
