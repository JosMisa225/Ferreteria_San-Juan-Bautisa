<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\InicializacionSistema;
use Illuminate\Database\Seeder;

/**
 * Crea el primer administrador con los datos ADMIN_* del archivo .env.
 */
class AdministradorInicialSeeder extends Seeder
{
    public function run(InicializacionSistema $inicializacion): void
    {
        $datos = config('ferreteria.admin');

        foreach (['email', 'password', 'dni'] as $campo) {
            if (blank($datos[$campo])) {
                throw new \RuntimeException('Falta ADMIN_'.strtoupper($campo).' en el archivo .env.');
            }
        }

        if (User::where('email', $datos['email'])->exists()) {
            $this->command?->info('El administrador ya existe; no se modificó.');

            return;
        }

        $inicializacion->crearAdministrador($datos);
        $this->command?->info("Administrador creado: {$datos['email']}");
    }
}
