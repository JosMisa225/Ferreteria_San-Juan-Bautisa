<?php

namespace App\Services;

use App\Models\Cargo;
use App\Models\Empleado;
use App\Models\Persona;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Crea el primer administrador: User → Empleado → Persona, más su Rol y Cargo.
 *
 * Problema circular: users.empleado_id es obligatorio, pero crear el Empleado
 * (ModelBase) exige un usuario autenticado para created_by. Se resuelve en una
 * sola transacción:
 *   1. Se crea el usuario con empleado_id/rol_id provisionales y las claves
 *      foráneas suspendidas SOLO durante la transacción.
 *   2. Ese usuario real queda como actor (Auth::setUser) y ModelBase registra
 *      created_by = admin en Rol, Cargo, Persona y Empleado.
 *   3. Se asignan al usuario los IDs reales y se reactivan las claves foráneas.
 * Si algo falla, la transacción revierte todo. Solo se usa para el primer usuario.
 */
class InicializacionSistema
{
    /**
     * @param  array{usuario:string,email:string,password:string,nombre:string,apellido:string,dni:string}  $datos
     */
    public function crearAdministrador(array $datos): User
    {
        if (User::query()->exists()) {
            throw new \LogicException('Ya existen usuarios: la inicialización solo crea el primer administrador.');
        }

        try {
            return DB::transaction(function () use ($datos) {
                $this->suspenderClavesForaneas();

                $admin = new User;
                $admin->forceFill([
                    'name' => $datos['usuario'],
                    'email' => $datos['email'],
                    'password' => $datos['password'],
                    'empleado_id' => 0, // provisional, se reemplaza abajo
                    'rol_id' => 0,      // provisional, se reemplaza abajo
                ])->save();

                Auth::setUser($admin);

                $rol = Rol::firstOrCreate(['nombre' => 'Administrador']);
                $cargo = Cargo::firstOrCreate(['nombre' => 'Administrador']);
                $persona = Persona::create([
                    'dni' => $datos['dni'],
                    // nombre y apellido de config/ferreteria.php (admin) son el primero de cada uno.
                    'primer_nombre' => $datos['nombre'],
                    'primer_apellido' => $datos['apellido'],
                    'correo' => $datos['email'],
                ]);
                $empleado = Empleado::create([
                    'persona_id' => $persona->id,
                    'cargo_id' => $cargo->id,
                    'fecha_contratacion' => now()->toDateString(),
                ]);

                $admin->forceFill([
                    'empleado_id' => $empleado->id,
                    'rol_id' => $rol->id,
                ])->save();

                $this->reactivarClavesForaneas();

                return $admin;
            });
        } finally {
            $this->reactivarClavesForaneas();
            Auth::forgetGuards();
        }
    }

    private function suspenderClavesForaneas(): void
    {
        match (DB::getDriverName()) {
            'mysql', 'mariadb' => DB::statement('SET FOREIGN_KEY_CHECKS=0'),
            // SQLite: aplaza la comprobación hasta el COMMIT de la transacción.
            'sqlite' => DB::statement('PRAGMA defer_foreign_keys = ON'),
            default => throw new \RuntimeException('Motor de base de datos no soportado para la inicialización.'),
        };
    }

    private function reactivarClavesForaneas(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }
}
