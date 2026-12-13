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
    /**
     * dni, primer y segundo nombre, primer y segundo apellido, nacimiento, sexo, correo.
     * El año de nacimiento coincide con el del DNI (dígitos 5 a 8).
     */
    private const NATURALES = [
        ['0601199500101', 'María', 'Fernanda', 'Rodríguez', 'Paz', '1995-04-12', 'F', 'maria.rodriguez@example.com'],
        ['0601198800202', 'José', 'Luis', 'Martínez', 'Cruz', '1988-09-03', 'M', 'jose.martinez@example.com'],
        ['0601199200303', 'Carmen', null, 'Hernández', 'Sosa', '1992-01-25', 'F', null],
        ['0601198500404', 'Luis', 'Alberto', 'García', null, '1985-07-30', 'M', 'luis.garcia@example.com'],
        ['0601200000505', 'Ana', 'Gabriela', 'López', 'Reyes', '2000-11-08', 'F', 'ana.lopez@example.com'],
        ['0601197900606', 'Carlos', null, 'Mejía', 'Ordóñez', '1979-02-14', 'M', null],
        ['0601199700707', 'Sofía', 'Isabel', 'Zelaya', 'Andino', '1997-06-21', 'F', 'sofia.zelaya@example.com'],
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

            foreach (self::NATURALES as [$dni, $nombre, $segundoNombre, $apellido, $segundoApellido, $nacimiento, $sexo, $correo]) {
                // Idempotente: si la persona ya existe (aunque esté en la papelera), no se repite.
                if (Persona::withTrashed()->where('dni', $dni)->exists()) {
                    continue;
                }
                $servicio->crear([
                    'tipo' => Cliente::NATURAL, 'dni' => $dni,
                    'primer_nombre' => $nombre, 'segundo_nombre' => $segundoNombre,
                    'primer_apellido' => $apellido, 'segundo_apellido' => $segundoApellido,
                    'fecha_nacimiento' => $nacimiento, 'sexo' => $sexo, 'correo' => $correo,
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
