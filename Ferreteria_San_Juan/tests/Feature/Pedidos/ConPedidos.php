<?php

namespace Tests\Feature\Pedidos;

use App\Models\Cliente;
use App\Models\DireccionCliente;
use App\Models\EstadoPedido;
use App\Models\EstadoRuta;
use App\Models\Persona;
use App\Models\RolRuta;
use App\Models\Ruta;
use App\Models\TipoEntrega;
use App\Models\TipoMovimiento;
use App\Models\TipoVehiculo;
use App\Models\User;
use App\Models\Venta;
use App\Services\DireccionService;
use App\Services\PedidoService;
use App\Services\RutaService;
use App\Services\VehiculoService;
use App\Services\VentaService;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Ventas\ConDatosDeVenta;

/** Datos comunes de las pruebas de pedidos: 10 martillos y 5 llaves en existencia. */
trait ConPedidos
{
    use ConDatosDeVenta;

    protected User $usuario;

    protected DireccionCliente $casa;

    protected Cliente $otroCliente;

    protected DireccionCliente $otraCasa;

    protected function prepararPedidos(): void
    {
        $this->usuario = $this->crearUsuario();
        $this->prepararVentas($this->usuario);
        $this->comoActor($this->usuario, function () {
            foreach (['Recibido', 'Preparando', 'En ruta', 'Entregado', 'Cancelado', 'No recibido'] as $nombre) {
                EstadoPedido::create(['nombre' => $nombre]);
            }
            foreach (['Domicilio', 'Retiro en tienda'] as $nombre) {
                TipoEntrega::create(['nombre' => $nombre]);
            }
            TipoMovimiento::create(['nombre' => 'Salida por pedido', 'naturaleza' => 'salida']);
            TipoMovimiento::create(['nombre' => 'Devolución por cancelación', 'naturaleza' => 'entrada']);
            TipoMovimiento::create(['nombre' => 'Devolución por pedido no preparado', 'naturaleza' => 'entrada']);
            foreach (['Programada', 'En curso', 'De regreso', 'Finalizada', 'Cancelada'] as $nombre) {
                EstadoRuta::create(['nombre' => $nombre]);
            }

            $persona = Persona::create(['dni' => '0601199500202', 'primer_nombre' => 'Luis', 'primer_apellido' => 'Mejía', 'fecha_nacimiento' => '1990-01-01']);
            $this->otroCliente = Cliente::create(['persona_id' => $persona->id]);
            $direcciones = app(DireccionService::class);
            $this->casa = $direcciones->crear(['cliente_id' => $this->cliente->id, 'direccion' => 'Barrio El Centro', 'ciudad' => 'Choluteca']);
            $this->otraCasa = $direcciones->crear(['cliente_id' => $this->otroCliente->id, 'direccion' => 'Colonia Los Mangos', 'ciudad' => 'San Lorenzo']);
        });
    }

    protected function idDe(string $modelo, string $nombre): int
    {
        return $modelo::where('nombre', $nombre)->value('id');
    }

    /**
     * Encargo a domicilio: 2 martillos y 1.5 llaves = L 731.00 + ISV 109.65.
     *
     * @return array<string, mixed>
     */
    protected function datos(array $cambios = []): array
    {
        return array_merge([
            'cliente_id' => $this->cliente->id,
            'metodo_pago_id' => $this->efectivo->id,
            'tipo_entrega_id' => $this->idDe(TipoEntrega::class, 'Domicilio'),
            'direccion_cliente_id' => $this->casa->id,
            'costo_envio' => '80.00',
            'fecha_entrega_estimada' => now()->addDay()->format('Y-m-d\TH:i'),
            'detalles' => [
                ['producto_id' => $this->martillo->id, 'cantidad' => '2'],
                ['producto_id' => $this->llave->id, 'cantidad' => '1.5'],
            ],
        ], $cambios);
    }

    /** @return array<string, mixed> */
    protected function datosRetiro(array $cambios = []): array
    {
        return $this->datos(['tipo_entrega_id' => $this->idDe(TipoEntrega::class, 'Retiro en tienda')] + $cambios);
    }

    protected function vender(array $cambios = []): Venta
    {
        return $this->comoActor($this->usuario, fn () => app(VentaService::class)->crear(
            $this->datosVenta($cambios + ['cliente_id' => $this->cliente->id])
        ));
    }

    /**
     * Agrega el pedido a la ruta como lo hace el formulario de la ruta (los pedidos se agregan a la ruta,
     * no la ruta al pedido). Lanza ValidationException si no se puede. Deja la sesión API del usuario.
     */
    protected function agregarARuta(int $pedidoId, int $rutaId): void
    {
        try {
            $this->comoActor($this->usuario, fn () => app(PedidoService::class)->agregarARutaProgramada($pedidoId, $rutaId));
        } finally {
            Sanctum::actingAs($this->usuario);
        }
    }

    /** Deja la ruta con exactamente estos pedidos (vacío: sin pedidos). */
    protected function pedidosDeRuta(int $rutaId, array $pedidos): void
    {
        try {
            $this->comoActor($this->usuario, fn () => DB::transaction(fn () => app(PedidoService::class)
                ->asignarPedidosARuta(Ruta::lockForUpdate()->findOrFail($rutaId), $pedidos)));
        } finally {
            Sanctum::actingAs($this->usuario);
        }
    }

    protected function crearRuta(string $placa = 'HAA1111'): Ruta
    {
        $repartidor = $this->crearUsuario()->empleado_id; // va en la ruta; no necesita cuenta

        return $this->comoActor($this->usuario, function () use ($placa, $repartidor) {
            $tipo = TipoVehiculo::firstOrCreate(['nombre' => 'Camión']);
            RolRuta::firstOrCreate(['nombre' => 'Conductor']);
            RolRuta::firstOrCreate(['nombre' => 'Repartidor']);
            $vehiculo = app(VehiculoService::class)->crear([
                'tipo_vehiculo_id' => $tipo->id, 'marca' => 'Isuzu', 'modelo' => 'NPR', 'placa' => $placa,
            ]);

            return app(RutaService::class)->crear([
                'vehiculo_id' => $vehiculo->id,
                'fecha' => today()->toDateString(),
                'conductor_id' => $this->usuario->empleado_id,
                'repartidores' => [$repartidor],
            ]);
        });
    }
}
