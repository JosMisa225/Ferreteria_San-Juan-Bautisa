<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\EstadoCotizacion;
use App\Models\EstadoPedido;
use App\Models\EstadoProducto;
use App\Models\EstadoRuta;
use App\Models\EstadoVenta;
use App\Models\MarcaVehiculo;
use App\Models\MetodoPago;
use App\Models\ModeloVehiculo;
use App\Models\RolRuta;
use App\Models\TipoEntrega;
use App\Models\TipoMovimiento;
use App\Models\TipoVehiculo;
use App\Models\UnidadMedida;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Valores iniciales de los catálogos, tomados de las notas del diseño DBML.
 * Idempotente: firstOrCreate no duplica si se ejecuta varias veces.
 * Marcas y marcas de vehículo quedan vacías: el diseño no define valores.
 */
class CatalogosSeeder extends Seeder
{
    /** @var array<class-string, list<string>> catálogos que solo tienen nombre */
    private const SOLO_NOMBRE = [
        Categoria::class => [
            'Herramientas eléctricas', 'Fontanería', 'Construcción', 'Pintura', 'Electricidad',
            'Herramientas manuales', 'Tornillería y fijación', 'Jardinería', 'Seguridad industrial',
        ],
        EstadoProducto::class => ['Activo', 'Descontinuado'],
        MetodoPago::class => ['Efectivo', 'Tarjeta', 'Transferencia'],
        EstadoCotizacion::class => ['Pendiente', 'Aprobada', 'Rechazada', 'Vencida', 'Vendida'],
        EstadoVenta::class => ['Pagada', 'Anulada'],
        EstadoPedido::class => ['Recibido', 'Preparando', 'En ruta', 'Entregado', 'Cancelado', 'No recibido'],
        TipoEntrega::class => ['Domicilio', 'Retiro en tienda'],
        EstadoRuta::class => ['Programada', 'En curso', 'Finalizada', 'Cancelada'],
        RolRuta::class => ['Conductor', 'Ayudante'],
        TipoVehiculo::class => ['Motocicleta', 'Pickup', 'Camión'],
    ];

    /** nombre => abreviatura */
    private const UNIDADES = [
        'Unidad' => 'und', 'Metro' => 'm', 'Libra' => 'lb', 'Saco' => 'saco',
        'Galón' => 'gal', 'Quintal' => 'qq', 'Metro cúbico' => 'm³',
    ];

    /** nombre => naturaleza (entrada suma al stock, salida resta) */
    private const TIPOS_MOVIMIENTO = [
        'Entrada por compra' => 'entrada',
        'Salida por venta' => 'salida',
        'Salida por pedido' => 'salida',
        'Devolución por anulación' => 'entrada',
        'Devolución por cancelación' => 'entrada',
        'Devolución por pedido no preparado' => 'entrada',
        'Ajuste positivo' => 'entrada',
        'Ajuste negativo' => 'salida',
    ];

    /**
     * Marcas y modelos de vehículos de reparto comunes en Honduras, con su tipo.
     * El formulario de vehículos los sugiere; se pueden registrar otros.
     * marca => [modelo => tipo]
     */
    private const MODELOS_VEHICULO = [
        'Honda' => ['CG 125' => 'Motocicleta', 'XR 150L' => 'Motocicleta'],
        'Yamaha' => ['YBR 125' => 'Motocicleta', 'XTZ 150' => 'Motocicleta'],
        'Suzuki' => ['GN 125' => 'Motocicleta'],
        'Bajaj' => ['Boxer 150' => 'Motocicleta'],
        'Toyota' => ['Hilux' => 'Pickup', 'Dyna' => 'Camión'],
        'Nissan' => ['Frontier' => 'Pickup'],
        'Mitsubishi' => ['L200' => 'Pickup', 'Canter' => 'Camión'],
        'Isuzu' => ['D-Max' => 'Pickup', 'NPR' => 'Camión'],
        'Hino' => ['Serie 300' => 'Camión'],
    ];

    public function run(): void
    {
        // Actor real y explícito para la auditoría (solo durante el seeder).
        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);

            DB::transaction(function () {
                foreach (self::SOLO_NOMBRE as $modelo => $nombres) {
                    foreach ($nombres as $nombre) {
                        $modelo::firstOrCreate(['nombre' => $nombre]);
                    }
                }
                foreach (self::UNIDADES as $nombre => $abreviatura) {
                    UnidadMedida::firstOrCreate(['nombre' => $nombre], ['abreviatura' => $abreviatura]);
                }
                foreach (self::TIPOS_MOVIMIENTO as $nombre => $naturaleza) {
                    TipoMovimiento::firstOrCreate(['nombre' => $nombre], ['naturaleza' => $naturaleza]);
                }
                foreach (self::MODELOS_VEHICULO as $marca => $modelos) {
                    $marca = MarcaVehiculo::firstOrCreate(['nombre' => $marca]);
                    foreach ($modelos as $modelo => $tipo) {
                        ModeloVehiculo::firstOrCreate(
                            ['marca_vehiculo_id' => $marca->id, 'nombre' => $modelo],
                            ['tipo_vehiculo_id' => TipoVehiculo::where('nombre', $tipo)->firstOrFail()->id],
                        );
                    }
                }
            });
        } finally {
            Auth::forgetGuards();
        }
    }
}
