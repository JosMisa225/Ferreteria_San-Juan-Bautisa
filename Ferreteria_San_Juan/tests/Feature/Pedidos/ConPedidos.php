<?php

namespace Tests\Feature\Pedidos;

use App\Models\CanalPedido;
use App\Models\Cliente;
use App\Models\DireccionCliente;
use App\Models\EstadoPedido;
use App\Models\EstadoRuta;
use App\Models\Pedido;
use App\Models\Persona;
use App\Models\RolRuta;
use App\Models\Ruta;
use App\Models\TipoEntrega;
use App\Models\TipoMovimiento;
use App\Models\TipoVehiculo;
use App\Models\User;
use App\Models\Venta;
use App\Services\DireccionService;
use App\Services\RutaService;
use App\Services\VehiculoService;
use App\Services\VentaService;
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
            foreach (['Recibido', 'Preparando', 'En ruta', 'Entregado', 'Cancelado'] as $nombre) {
                EstadoPedido::create(['nombre' => $nombre]);
            }
            foreach (['WhatsApp', 'Llamada', Pedido::MOSTRADOR] as $nombre) {
                CanalPedido::create(['nombre' => $nombre]);
            }
            foreach (['Domicilio', 'Retiro en tienda'] as $nombre) {
                TipoEntrega::create(['nombre' => $nombre]);
            }
            TipoMovimiento::create(['nombre' => 'Salida por pedido', 'naturaleza' => 'salida']);
            TipoMovimiento::create(['nombre' => 'Devolución por cancelación', 'naturaleza' => 'entrada']);
            foreach (['Programada', 'En curso', 'Finalizada', 'Cancelada'] as $nombre) {
                EstadoRuta::create(['nombre' => $nombre]);
            }

            $persona = Persona::create(['dni' => '0601199500202', 'nombre' => 'Luis', 'apellido' => 'Mejía']);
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
     * Pedido por WhatsApp a domicilio: 2 martillos y 1.5 llaves = L 731.00 + ISV 109.65.
     *
     * @return array<string, mixed>
     */
    protected function datos(array $cambios = []): array
    {
        return array_merge([
            'cliente_id' => $this->cliente->id,
            'canal_pedido_id' => $this->idDe(CanalPedido::class, 'WhatsApp'),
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

    protected function crearRuta(string $placa = 'HAA1111'): Ruta
    {
        return $this->comoActor($this->usuario, function () use ($placa) {
            $tipo = TipoVehiculo::firstOrCreate(['nombre' => 'Camión']);
            $conductor = RolRuta::firstOrCreate(['nombre' => 'Conductor']);
            $vehiculo = app(VehiculoService::class)->crear([
                'tipo_vehiculo_id' => $tipo->id, 'marca' => 'Isuzu', 'modelo' => 'NPR', 'placa' => $placa,
            ]);

            return app(RutaService::class)->crear([
                'vehiculo_id' => $vehiculo->id,
                'fecha' => today()->toDateString(),
                'personal' => [['empleado_id' => $this->usuario->empleado_id, 'rol_ruta_id' => $conductor->id]],
            ]);
        });
    }
}
