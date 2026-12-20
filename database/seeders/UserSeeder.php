<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public static function adminEmail(): string
    {
        $email = config('instalacion.admin_email');
        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('Configura INITIAL_ADMIN_EMAIL con un correo válido antes de ejecutar la instalación.');
        }

        return $email;
    }

    /**
     * Crea la cuenta administrativa inicial sin escribir columnas retiradas.
     * El nombre de la persona vive en `datos_generales` (ver InitialSeeder).
     */
    public function run(): void
    {
        $email = self::adminEmail();
        $usuario = User::where('email', $email)->first();

        if ($usuario && ! $usuario->roles()->where('nombre', Role::ADMIN)->exists()) {
            throw new \RuntimeException('INITIAL_ADMIN_EMAIL corresponde a una cuenta existente sin rol admin; no se asignarán privilegios automáticamente.');
        }

        if (! $usuario) {
            $password = config('instalacion.admin_password');
            if (! is_string($password) || strlen($password) < 12) {
                throw new \RuntimeException('Configura INITIAL_ADMIN_PASSWORD con al menos 12 caracteres para crear la cuenta inicial.');
            }

            User::create([
                'email' => $email,
                'password' => Hash::make($password),
                'tipo' => 1,
                'estatus' => true,
            ]);
        }

        $this->command?->info('Cuenta administrativa verificada.');
    }
}
