<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public const ADMIN_EMAIL = 'admin@tecvalles.mx';

    public const ADMIN_PASSWORD = '12345678';

    /**
     * Crea la cuenta administrativa inicial sin escribir columnas retiradas.
     * El nombre de la persona vive en `datos_generales` (ver InitialSeeder).
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => self::ADMIN_EMAIL],
            [
                'password' => Hash::make(self::ADMIN_PASSWORD),
                'tipo' => 1,
                'estatus' => true,
            ]
        );

        $this->command?->info('Cuenta administrativa verificada.');
    }
}
