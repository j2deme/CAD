<?php

namespace Tests\Feature\Auth;

use App\Models\Departamento;
use App\Models\Role;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_requires_authentication(): void
    {
        $this->get('/register')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_public_registration_does_not_create_users(): void
    {
        $this->post('/register', $this->datosRegistro())
            ->assertRedirect(route('login'));

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_user_without_admin_or_cad_role_cannot_register_users(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->get('/register')
            ->assertRedirect(route('inicio'))
            ->assertSessionHas('error');

        $this->actingAs($usuario)
            ->post('/register', $this->datosRegistro())
            ->assertRedirect(route('inicio'));

        $this->assertDatabaseMissing('users', ['email' => 'nuevo@example.test']);
    }

    public function test_admin_and_cad_can_register_users_with_pending_email_verification(): void
    {
        Notification::fake();
        $departamento = Departamento::create(['nombre' => 'Sistemas']);
        $rolJefe = Role::firstOrCreate(['nombre' => Role::JEFE_DEPARTAMENTO]);

        foreach ([Role::ADMIN, Role::CAD] as $indice => $nombreRol) {
            $operador = $this->usuarioConRol($nombreRol);
            $email = "nuevo{$indice}@example.test";

            $response = $this->actingAs($operador)->post('/register', $this->datosRegistro([
                'email' => $email,
                'departamento' => $departamento->id,
                'roles' => [$rolJefe->id],
            ]));

            $response->assertRedirect(RouteServiceProvider::HOME);

            $nuevo = User::where('email', $email)->firstOrFail();

            $this->assertNull($nuevo->email_verified_at);
            $this->assertTrue($nuevo->datoGeneral()->exists());
            $this->assertSame('Nuevo', $nuevo->datoGeneral->nombre);
            $this->assertTrue($nuevo->participante()->exists());
            $this->assertTrue($nuevo->roles->contains('id', $rolJefe->id));

            Notification::assertSentTo($nuevo, VerifyEmail::class);
        }
    }

    public function test_admin_created_account_can_verify_its_email_with_the_signed_link(): void
    {
        Notification::fake();
        $admin = $this->usuarioConRol(Role::ADMIN);
        $departamento = Departamento::create(['nombre' => 'Sistemas']);

        $this->actingAs($admin)->post('/register', $this->datosRegistro([
            'departamento' => $departamento->id,
        ]))->assertRedirect(RouteServiceProvider::HOME);

        $nuevo = User::where('email', 'nuevo@example.test')->firstOrFail();
        $this->assertNull($nuevo->email_verified_at);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $nuevo->id, 'hash' => sha1($nuevo->email)]
        );

        $this->actingAs($nuevo)
            ->get($verificationUrl)
            ->assertRedirect(RouteServiceProvider::HOME.'?verified=1');

        $this->assertTrue($nuevo->fresh()->hasVerifiedEmail());
    }

    private function datosRegistro(array $overrides = []): array
    {
        $departamento = Departamento::firstOrCreate(['nombre' => 'Sistemas']);

        return array_merge([
            'nombre' => 'Nuevo',
            'apellidoP' => 'Usuario',
            'apellidoM' => 'Prueba',
            'email' => 'nuevo@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'departamento' => $departamento->id,
            'roles' => [],
            'tipo_usuario' => 1,
            'plantel' => 'TecNM',
            'puesto' => 'Docente',
            'horas_nombramiento' => 20,
        ], $overrides);
    }

    private function usuarioConRol(string $nombreRol): User
    {
        $usuario = User::factory()->create();
        $rol = Role::firstOrCreate(['nombre' => $nombreRol]);
        $usuario->roles()->attach($rol->id);

        return $usuario;
    }
}
