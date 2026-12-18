<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'nombre' => 'Test User',
                'apellidoP' => 'Paterno',
                'apellidoM' => 'Materno',
                'email' => 'test@example.com',
                'telefono' => '555-0101',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->datoGeneral->nombre);
        $this->assertSame('Paterno', $user->datoGeneral->apellido_paterno);
        $this->assertSame('Materno', $user->datoGeneral->apellido_materno);
        $this->assertSame('555-0101', $user->datoGeneral->telefono);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'nombre' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
        Notification::assertNotSentTo($user, VerifyEmail::class);
    }

    public function test_profile_update_creates_missing_general_data_without_instructor(): void
    {
        Notification::fake();

        $user = User::forceCreate([
            'email' => 'sin-datos@example.test',
            'password' => Hash::make('password'),
            'tipo' => 1,
            'estatus' => true,
        ]);

        $this->assertNull($user->datoGeneral);

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'nombre' => 'Sin Datos',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertNotNull($user->datoGeneral);
        $this->assertSame('Sin Datos', $user->datoGeneral->nombre);
        $this->assertNull($user->instructor);
    }

    public function test_cvu_upload_without_instructor_profile_does_not_modify_instructor(): void
    {
        Storage::fake('custom_public');

        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'nombre' => 'Sin Instructor',
                'email' => $user->email,
                'cvu' => UploadedFile::fake()->create('cvu.pdf', 100, 'application/pdf'),
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNull($user->instructor()->first());
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
