<?php

namespace Database\Factories;

use App\Models\DatoGeneral;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'tipo' => 1,
            'estatus' => true,
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Cada cuenta de la aplicación tiene sus datos generales asociados.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (User $user) {
            if ($user->datoGeneral()->exists()) {
                return;
            }

            DatoGeneral::create([
                'user_id' => $user->id,
                'nombre' => fake()->firstName(),
                'apellido_paterno' => fake()->lastName(),
                'apellido_materno' => fake()->lastName(),
            ]);
        });
    }
}
