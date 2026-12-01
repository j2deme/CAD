<?php

namespace App\Console\Commands;

use App\Models\Departamento;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncJefesDepartamento extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cad:sync-jefes {--dry-run : Muestra los cambios sin aplicarlos}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Normaliza roles duplicados y alinea la jefatura de departamentos con la adscripción de los usuarios';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $cambios = 0;

        if ($dryRun) {
            $this->warn('Modo simulación: no se guardará ningún cambio.');
        }

        DB::beginTransaction();

        try {
            $cambios += $this->fusionarRolesDuplicados($dryRun);
            $cambios += $this->eliminarPivotesDuplicados($dryRun);
            $cambios += $this->sincronizarDepartamentos($dryRun);

            if ($dryRun) {
                DB::rollBack();
            } else {
                DB::commit();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('No se pudo completar la sincronización: ' . $e->getMessage());
            return self::FAILURE;
        }

        $this->info($dryRun
            ? "Simulación completada. Cambios detectados: {$cambios}."
            : "Sincronización completada. Cambios aplicados: {$cambios}.");

        return self::SUCCESS;
    }

    /**
     * Une roles cuyo nombre solo difiere en mayúsculas o acentos.
     */
    private function fusionarRolesDuplicados(bool $dryRun): int
    {
        $cambios = 0;
        $grupos = Role::orderBy('id')->get()->groupBy(fn ($role) => Role::normalizar($role->nombre));

        foreach ($grupos as $nombreNormalizado => $roles) {
            if ($roles->count() < 2) {
                continue;
            }

            $principal = $roles->first();
            $duplicados = $roles->slice(1);

            foreach ($duplicados as $duplicado) {
                $this->line("Rol duplicado: \"{$duplicado->nombre}\" (id {$duplicado->id}) → \"{$principal->nombre}\" (id {$principal->id})");

                if (!$dryRun) {
                    DB::table('user_roles')
                        ->where('role_id', $duplicado->id)
                        ->update(['role_id' => $principal->id]);

                    $duplicado->delete();
                }

                $cambios++;
            }
        }

        if ($cambios === 0) {
            $this->line('Roles: sin duplicados.');
        }

        return $cambios;
    }

    /**
     * Elimina filas repetidas en la tabla pivote user_roles.
     */
    private function eliminarPivotesDuplicados(bool $dryRun): int
    {
        $cambios = 0;

        $duplicados = DB::table('user_roles')
            ->select('user_id', 'role_id', DB::raw('COUNT(*) as total'))
            ->groupBy('user_id', 'role_id')
            ->having('total', '>', 1)
            ->get();

        foreach ($duplicados as $duplicado) {
            $sobrantes = DB::table('user_roles')
                ->where('user_id', $duplicado->user_id)
                ->where('role_id', $duplicado->role_id)
                ->orderBy('id')
                ->pluck('id')
                ->slice(1);

            foreach ($sobrantes as $id) {
                $this->line("Pivote duplicado: user_id {$duplicado->user_id}, role_id {$duplicado->role_id} (id {$id})");

                if (!$dryRun) {
                    DB::table('user_roles')->where('id', $id)->delete();
                }

                $cambios++;
            }
        }

        if ($cambios === 0) {
            $this->line('Asignaciones de rol: sin duplicados.');
        }

        return $cambios;
    }

    /**
     * Asegura que cada departamento con jefe tenga un usuario válido con el rol
     * y que su adscripción coincida con el departamento que encabeza.
     */
    private function sincronizarDepartamentos(bool $dryRun): int
    {
        $cambios = 0;
        $roleJefe = Role::where('nombre', Role::JEFE_DEPARTAMENTO)->first();

        if (!$roleJefe) {
            $this->error('No existe el rol "' . Role::JEFE_DEPARTAMENTO . '". Se omite la sincronización de jefaturas.');
            return 0;
        }

        foreach (Departamento::with('user.datos_generales')->get() as $departamento) {
            if (!$departamento->user_id) {
                continue;
            }

            $usuario = $departamento->user;

            if (!$usuario) {
                $this->line("Departamento \"{$departamento->nombre}\": jefe inexistente, se libera la asignación.");

                if (!$dryRun) {
                    $departamento->user_id = null;
                    $departamento->save();
                }

                $cambios++;
                continue;
            }

            $esJefe = $usuario->roles->contains(function ($rol) {
                return Role::normalizar($rol->nombre) === Role::normalizar(Role::JEFE_DEPARTAMENTO);
            });

            if (!$esJefe) {
                $this->line("Departamento \"{$departamento->nombre}\": {$usuario->email} no tiene el rol de jefe, se le asigna.");

                if (!$dryRun) {
                    $usuario->roles()->syncWithoutDetaching([$roleJefe->id]);
                }

                $cambios++;
            }

            $datos = $usuario->datos_generales;
            if ($datos && $datos->departamento_id !== $departamento->id) {
                $this->line("Usuario {$usuario->email}: adscripción {$datos->departamento_id} → {$departamento->id} (\"{$departamento->nombre}\").");

                if (!$dryRun) {
                    $datos->departamento_id = $departamento->id;
                    $datos->save();
                }

                $cambios++;
            }
        }

        if ($cambios === 0) {
            $this->line('Jefaturas: todo en orden.');
        }

        return $cambios;
    }
}
