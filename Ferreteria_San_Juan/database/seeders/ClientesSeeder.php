<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Persona;
use App\Models\User;
use App\Services\ClienteService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * 10 clientes de prueba fijos: 7 naturales y 3 jurídicos (solo entorno local).
 * Usa ClienteService, así que cada cliente se crea con su persona o empresa
 * y la auditoría del administrador. Los DNI y RTN son ficticios.
 */
class ClientesSeeder extends Seeder
{
    /** dni, nombre, apellido, sexo, correo */
    private const NATURALES = [
        ['0601199500101', 'María', 'Rodríguez', 'F', 'maria.rodriguez@example.com'],
        ['0601198800202', 'José', 'Martínez', 'M', 'jose.martinez@example.com'],
        ['0601199200303', 'Carmen', 'Hernández', 'F', null],
        ['0601198500404', 'Luis', 'García', 'M', 'luis.garcia@example.com'],
        ['0601200000505', 'Ana', 'López', 'F', 'ana.lopez@example.com'],
        ['0601197900606', 'Carlos', 'Mejía', 'M', null],
        ['0601199700707', 'Sofía', 'Zelaya', 'F', 'sofia.zelaya@example.com'],
    ];

    /** razón social, rtn, correo, dirección */
    private const JURIDICOS = [
        ['Constructora El Sur S. de R.L.', '06019012345601', 'compras@constructoraelsur.example', 'Barrio El Centro, Choluteca'],
        ['Inversiones Pacífico S.A.', '06019012345602', 'proveedores@pacifico.example', 'Colonia Los Llanos, Choluteca'],
        ['Contratistas Unidos de Honduras', '06019012345603', null, 'Barrio San Antonio, San Marcos de Colón'],
    ];

    public function run(ClienteService $servicio): void
    {
        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);

            foreach (self::NATURALES as [$dni, $nombre, $apellido, $sexo, $correo]) {
                // Idempotente: si la persona ya existe (aunque esté en la papelera), no se repite.
                if (Persona::withTrashed()->where('dni', $dni)->exists()) {
                    continue;
                }
                $servicio->crear([
                    'tipo' => Cliente::NATURAL, 'dni' => $dni, 'nombre' => $nombre,
                    'apellido' => $apellido, 'sexo' => $sexo, 'correo' => $correo,
                ]);
            }

            foreach (self::JURIDICOS as [$razonSocial, $rtn, $correo, $direccion]) {
                if (Empresa::withTrashed()->where('rtn', $rtn)->exists()) {
                    continue;
                }
                $servicio->crear([
                    'tipo' => Cliente::JURIDICO, 'razon_social' => $razonSocial,
                    'rtn' => $rtn, 'correo' => $correo, 'direccion' => $direccion,
                ]);
            }
        } finally {
            Auth::forgetGuards();
        }
    }
}
