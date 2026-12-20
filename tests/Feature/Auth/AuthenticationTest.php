<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(RouteServiceProvider::HOME);
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_unverified_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(RouteServiceProvider::HOME);
    }

    public function test_cuenta_inactiva_no_puede_iniciar_sesion(): void
    {
        $user = User::factory()->create(['estatus' => false]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'estatus' => 0]);
    }

    public function test_cuenta_desactivada_pierde_acceso_en_sesion_existente(): void
    {
        $user = User::factory()->create(['estatus' => true]);
        $this->actingAs($user);
        $user->update(['estatus' => false]);
        $this->get(route('inicio'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_token_de_cuenta_inactiva_no_permite_acceso_api(): void
    {
        $user = User::factory()->create(['estatus' => true]);
        $token = $user->createToken('test')->plainTextToken;
        $user->update(['estatus' => false]);
        $this->withToken($token)->getJson('/api/user')->assertForbidden();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
