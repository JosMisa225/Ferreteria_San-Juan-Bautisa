<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\DireccionCliente;
use App\Models\Empresa;
use App\Models\Persona;
use App\Models\User;
use App\Services\DireccionService;
use App\Services\TelefonoService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Datos de prueba (solo entorno local) para los clientes de ClientesSeeder:
 * 8 direcciones de entrega y 1–2 teléfonos por cliente. Direcciones y
 * números son ficticios. Usa los servicios, con la auditoría del
 * administrador. No repite direcciones ni cambia teléfonos ya registrados.
 */
class DireccionesClientesSeeder extends Seeder
{
    /** DNI o RTN del cliente => [dirección, referencia, ciudad] */
    private const DIRECCIONES = [
        ['0601199500101', 'Barrio El Centro, avenida Valle, casa 12', 'Frente al parque central', 'Choluteca'],
        ['0601199500101', 'Colonia Las Palmas, bloque C, casa 4', null, 'Choluteca'],
        ['0601198800202', 'Barrio La Esperanza, 3.ª calle', 'Portón verde, a la par de la pulpería', 'Choluteca'],
        ['0601199200303', 'Aldea El Guayabo, carretera a Orocuina km 4', 'Después del puente', 'Orocuina'],
        ['0601198500404', 'Barrio San Antonio, calle principal', null, 'San Marcos de Colón'],
        ['06019012345601', 'Residencial Los Llanos, lote 18 (obra en construcción)', 'Preguntar por el maestro de obra', 'Choluteca'],
        ['06019012345601', 'Bodega: Barrio Cabañas, salida a Tegucigalpa', 'Bodega gris con portón negro', 'Choluteca'],
        ['06019012345603', 'Proyecto Residencial El Triunfo, etapa 2', 'Entrada por la gasolinera', 'El Triunfo'],
    ];

    /**
     * DNI o RTN => teléfonos. Inversiones Pacífico no aparece: también es
     * proveedor y ya tiene los teléfonos de su empresa.
     */
    private const TELEFONOS = [
        '0601199500101' => ['9871-2201', '2782-1101'],
        '0601198800202' => ['9871-2202'],
        '0601199200303' => ['3341-2203'],
        '0601198500404' => ['9871-2204', '2780-1104'],
        '0601200000505' => ['8805-2205'],
        '0601197900606' => ['9871-2206'],
        '0601199700707' => ['3341-2207'],
        '06019012345601' => ['2782-5501', '9871-5501'],
        '06019012345603' => ['2780-5503'],
    ];

    public function run(DireccionService $direcciones, TelefonoService $telefonos): void
    {
        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);

            foreach (self::DIRECCIONES as [$documento, $direccion, $referencia, $ciudad]) {
                $cliente = $this->cliente($documento);
                $existe = DireccionCliente::withTrashed()
                    ->where('cliente_id', $cliente->id)->where('direccion', $direccion)->exists();
                if (! $existe) {
                    $direcciones->crear([
                        'cliente_id' => $cliente->id, 'direccion' => $direccion,
                        'referencia' => $referencia, 'ciudad' => $ciudad,
                    ]);
                }
            }

            foreach (self::TELEFONOS as $documento => $numeros) {
                $dueno = $this->duenoTelefonos($documento);
                // Solo si aún no tiene ninguno (ni en la papelera): no pisa cambios hechos a mano.
                if (! $dueno->telefonos()->withTrashed()->exists()) {
                    DB::transaction(fn () => $telefonos->sincronizar($dueno, $numeros));
                }
            }
        } finally {
            Auth::forgetGuards();
        }
    }

    private function cliente(string $documento): Cliente
    {
        return strlen($documento) === 13
            ? Cliente::whereHas('persona', fn ($q) => $q->where('dni', $documento))->firstOrFail()
            : Cliente::whereHas('empresa', fn ($q) => $q->where('rtn', $documento))->firstOrFail();
    }

    private function duenoTelefonos(string $documento): Persona|Empresa
    {
        return strlen($documento) === 13
            ? Persona::where('dni', $documento)->firstOrFail()
            : Empresa::where('rtn', $documento)->firstOrFail();
    }
}
