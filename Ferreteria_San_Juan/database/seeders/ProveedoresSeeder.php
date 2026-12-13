<?php

namespace Database\Seeders;

use App\Models\CargoContacto;
use App\Models\Empresa;
use App\Models\Proveedor;
use App\Models\User;
use App\Services\ProveedorService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * 5 proveedores de prueba fijos (solo entorno local), con teléfonos y
 * contactos. Inversiones Pacífico ya es cliente jurídico (ClientesSeeder):
 * se reutiliza su empresa, igual que hace la pantalla con un RTN existente.
 *
 * Usa ProveedorService, con la auditoría del administrador. RTN, DNI,
 * teléfonos y correos son ficticios. No repite un proveedor ya registrado.
 */
class ProveedoresSeeder extends Seeder
{
    /**
     * razón social, rtn, correo, dirección, teléfonos,
     * contactos [nombre, apellido, dni|null, cargo, teléfono|null, correo|null]
     */
    private const PROVEEDORES = [
        ['Distribuidora Ferretera del Sur S.A.', '06019015000101', 'ventas@ferresur.example', 'Carretera Panamericana, Choluteca',
            ['2782-1010', '9810-1010'],
            [['Roberto', 'Aguilar', '0601198000111', 'Agente de ventas', '9811-1111', 'roberto.aguilar@ferresur.example'],
                ['Patricia', 'Osorio', null, 'Encargado de cobros', '2782-1011', null]]],
        ['Cementos y Agregados de Honduras', '08019015000202', 'pedidos@cemagre.example', 'Zona industrial, Comayagüela',
            ['2234-2020'],
            [['Mario', 'Fiallos', null, 'Gerente', '9822-2222', 'mario.fiallos@cemagre.example']]],
        ['Eléctricos Centroamericanos S. de R.L.', '05019015000303', 'contacto@electricos-ca.example', 'Barrio Guamilito, San Pedro Sula',
            ['2552-3030', '2552-3031'],
            [['Karla', 'Bonilla', '0501199000333', 'Agente de ventas', '9833-3333', null]]],
        ['Pinturas Tropicales S.A.', '08019015000404', null, 'Boulevard del Norte, Tegucigalpa',
            ['2239-4040'],
            [['Hugo', 'Cárcamo', null, 'Agente de ventas', '9844-4444', 'hugo.carcamo@pinturastropicales.example'],
                ['Daniela', 'Ríos', null, 'Gerente', '2239-4041', null]]],
        // También es cliente jurídico: mismos datos de su empresa.
        ['Inversiones Pacífico S.A.', '06019012345602', 'proveedores@pacifico.example', 'Colonia Los Llanos, Choluteca',
            ['2780-5050'],
            [['Fernando', 'Cruz', null, 'Agente de ventas', '9855-5555', null]]],
    ];

    public function run(ProveedorService $servicio): void
    {
        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);

            foreach (self::PROVEEDORES as [$razonSocial, $rtn, $correo, $direccion, $telefonos, $contactos]) {
                // Idempotente: si la empresa ya es proveedor (aunque esté en la papelera), no se repite.
                $empresa = Empresa::withTrashed()->where('rtn', $rtn)->first();
                if ($empresa && Proveedor::withTrashed()->where('empresa_id', $empresa->id)->exists()) {
                    continue;
                }

                $proveedor = $servicio->crear([
                    'razon_social' => $razonSocial, 'rtn' => $rtn, 'correo' => $correo,
                    'direccion' => $direccion, 'telefonos' => $telefonos,
                    'confirmar_rtn' => $rtn, // si ya es cliente jurídico, es la misma empresa
                ]);

                foreach ($contactos as [$nombre, $apellido, $dni, $cargo, $telefono, $correoContacto]) {
                    $servicio->agregarContacto($proveedor->id, [
                        'nombre' => $nombre, 'apellido' => $apellido, 'dni' => $dni,
                        'cargo_contacto_id' => CargoContacto::where('nombre', $cargo)->firstOrFail()->id,
                        'telefono' => $telefono, 'correo' => $correoContacto,
                    ]);
                }
            }
        } finally {
            Auth::forgetGuards();
        }
    }
}
