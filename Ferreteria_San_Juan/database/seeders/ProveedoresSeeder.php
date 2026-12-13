<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Empresa;
use App\Models\Marca;
use App\Models\Proveedor;
use App\Models\User;
use App\Services\ProveedorService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * 5 proveedores de prueba fijos (solo entorno local), con teléfonos,
 * contacto de cada teléfono y las categorías que surten. Inversiones Pacífico ya es cliente jurídico (ClientesSeeder):
 * se reutiliza su empresa, igual que hace la pantalla con un RTN existente.
 *
 * Usa ProveedorService, con la auditoría del administrador. RTN,
 * teléfonos y correos son ficticios. No repite un proveedor ya registrado.
 */
class ProveedoresSeeder extends Seeder
{
    /** razón social, rtn, correo, dirección, teléfonos, contacto de cada teléfono (mismo orden), categorías que surte, marcas que distribuye */
    private const PROVEEDORES = [
        ['Distribuidora Ferretera del Sur S.A.', '06019015000101', 'ventas@ferresur.example', 'Carretera Panamericana, Choluteca',
            ['2782-1010', '9810-1010'], ['Roberto Aguilar', 'Sandra Mejía'], ['Herramientas eléctricas', 'Fontanería', 'Pintura'], ['Truper', 'DeWalt', 'Amanco']],
        ['Cementos y Agregados de Honduras', '08019015000202', 'pedidos@cemagre.example', 'Zona industrial, Comayagüela',
            ['2234-2020'], ['Mario Fiallos'], ['Construcción'], ['Argos']],
        ['Eléctricos Centroamericanos S. de R.L.', '05019015000303', 'contacto@electricos-ca.example', 'Barrio Guamilito, San Pedro Sula',
            ['2552-3030', '2552-3031'], ['Karla Bonilla', null], ['Electricidad', 'Herramientas eléctricas'], ['Eagle', 'Sylvania', 'DeWalt']],
        ['Pinturas Tropicales S.A.', '08019015000404', null, 'Boulevard del Norte, Tegucigalpa',
            ['2239-4040'], ['Hugo Cárcamo'], ['Pintura'], ['Sherwin-Williams']],
        // También es cliente jurídico: mismos datos de su empresa.
        ['Inversiones Pacífico S.A.', '06019012345602', 'proveedores@pacifico.example', 'Colonia Los Llanos, Choluteca',
            ['2780-5050'], [null], ['Construcción', 'Fontanería'], []], // arena y bloque: sin marca
    ];

    public function run(ProveedorService $servicio): void
    {
        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);

            foreach (self::PROVEEDORES as [$razonSocial, $rtn, $correo, $direccion, $telefonos, $contactos, $categorias, $marcas]) {
                // Idempotente: si la empresa ya es proveedor (aunque esté en la papelera), no se repite.
                $empresa = Empresa::withTrashed()->where('rtn', $rtn)->first();
                if ($empresa && Proveedor::withTrashed()->where('empresa_id', $empresa->id)->exists()) {
                    continue;
                }

                $servicio->crear([
                    'razon_social' => $razonSocial, 'rtn' => $rtn, 'correo' => $correo,
                    'direccion' => $direccion, 'telefonos' => $telefonos, 'contactos' => $contactos,
                    'categorias' => Categoria::whereIn('nombre', $categorias)->pluck('id')->all(),
                    'marcas' => Marca::whereIn('nombre', $marcas)->pluck('id')->all(),
                    'confirmar_rtn' => $rtn, // si ya es cliente jurídico, es la misma empresa
                ]);
            }
        } finally {
            Auth::forgetGuards();
        }
    }
}
