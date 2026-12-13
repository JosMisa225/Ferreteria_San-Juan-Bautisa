<?php

namespace Database\Seeders;

use App\Models\Cargo;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * Valores iniciales de cargos y roles (tomados del diseño DBML).
 * El actor de auditoría es el administrador inicial.
 */
class CatalogosAccesoSeeder extends Seeder
{
    private const CARGOS = ['Administrador', 'Vendedor', 'Cajero', 'Bodeguero', 'Conductor', 'Repartidor', 'Ayudante'];

    private const ROLES = ['Administrador', 'Cajero', 'Bodeguero', 'Repartidor'];

    public function run(): void
    {
        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);

            foreach (self::CARGOS as $nombre) {
                Cargo::firstOrCreate(['nombre' => $nombre]);
            }
            foreach (self::ROLES as $nombre) {
                Rol::firstOrCreate(['nombre' => $nombre]);
            }
        } finally {
            Auth::forgetGuards();
        }
    }
}
