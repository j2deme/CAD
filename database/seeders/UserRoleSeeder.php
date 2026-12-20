<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Database\Seeder;
use RuntimeException;

class UserRoleSeeder extends Seeder
{
    /**
     * Asigna el rol administrativo a la cuenta inicial sin usar IDs fijos.
     */
    public function run(): void
    {
        $usuario = User::where('email', UserSeeder::adminEmail())->first();
        $rol = Role::where('nombre', Role::ADMIN)->first();

        if (! $usuario || ! $rol) {
            throw new RuntimeException(
                'Ejecuta RoleSeeder y UserSeeder antes de UserRoleSeeder.'
            );
        }

        UserRole::firstOrCreate([
            'user_id' => $usuario->id,
            'role_id' => $rol->id,
        ]);

        $this->command?->info('Rol administrativo verificado.');
    }
}
