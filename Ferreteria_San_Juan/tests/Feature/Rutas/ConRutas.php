<?php

namespace Tests\Feature\Rutas;

use App\Models\Cargo;
use App\Models\Cliente;
use App\Models\DireccionCliente;
use App\Models\Empleado;
use App\Models\EntregaRuta;
use App\Models\EstadoPedido;
use App\Models\EstadoRuta;
use App\Models\Pedido;
use App\Models\Persona;
use App\Models\Rol;
use App\Models\RolRuta;
use App\Models\TipoEntrega;
use App\Models\TipoVehiculo;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\VehiculoService;
use Illuminate\Support\Facades\Auth;

/** Datos comunes de las pruebas de rutas. */
trait ConRutas
{
    private User $usuario;

    private Vehiculo $camion;

    private Vehiculo $pickup;

    private Empleado $rosa;

    private Empleado $kevin;

    private Empleado $marvin;

    private Empleado $elvin;

    private RolRuta $conductor;

    private RolRuta $repartidor;

    /** Kevin reparte en las rutas de prueba: su cuenta es la que marca las entregas. */
    protected function repartidor(): User
    {
        $kevin = User::where('empleado_id', $this->kevin->id)->firstOrFail();
        if ($kevin->rol?->nombre !== Rol::REPARTIDOR) {
            $this->comoActor(fn () => $kevin->update(['rol_id' => Rol::firstOrCreate(['nombre' => Rol::REPARTIDOR])->id]));
        }

        return $kevin->fresh();
    }

    private function prepararRutas(): void
    {
        $this->travelTo(now()->setTime(20, 0)); // de noche: «hoy» debe seguir la hora de Honduras
        $this->usuario = $this->crearUsuario();
        $this->rosa = $this->crearUsuario()->empleado;
        $this->kevin = $this->crearUsuario()->empleado;
        $this->marvin = $this->crearUsuario()->empleado;
        $this->elvin = $this->crearUsuario()->empleado;

        $this->comoActor(function () {
            // Rosa y Marvin manejan; Kevin y Elvin reparten (config/ferreteria.php: cargos por papel).
            $conductor = Cargo::firstOrCreate(['nombre' => 'Conductor']);
            $this->rosa->update(['cargo_id' => $conductor->id]);
            $this->marvin->update(['cargo_id' => $conductor->id]);
            $repartidor = Cargo::firstOrCreate(['nombre' => 'Repartidor']);
            $this->kevin->update(['cargo_id' => $repartidor->id]);
            $this->elvin->update(['cargo_id' => $repartidor->id]);

            foreach (['Programada', 'En curso', 'De regreso', 'Finalizada', 'Cancelada'] as $nombre) {
                EstadoRuta::create(['nombre' => $nombre]);
            }
            $this->conductor = RolRuta::create(['nombre' => 'Conductor']);
            $this->repartidor = RolRuta::create(['nombre' => 'Repartidor']);
            $tipo = TipoVehiculo::create(['nombre' => 'Camión']);
            $crear = fn ($placa) => app(VehiculoService::class)->crear([
                'tipo_vehiculo_id' => $tipo->id, 'marca' => 'Isuzu', 'modelo' => 'NPR', 'placa' => $placa,
            ]);
            $this->camion = $crear('HAA1111');
            $this->pickup = $crear('HAA2222');
        });
    }

    /**
     * Le asigna a la ruta un pedido a domicilio ya preparado (una ruta sin
     * pedidos no sale). Se crea directo, sin inventario: aquí se prueba la ruta.
     */
    private function conPedido(int $rutaId): Pedido
    {
        // Sin comoActor: este no debe cerrar la sesión con la que la prueba hace las peticiones.
        Auth::setUser($this->usuario);
        (function () use ($rutaId, &$pedido) {
            foreach (['Preparando', 'En ruta', 'Entregado', 'No recibido'] as $nombre) {
                EstadoPedido::firstOrCreate(['nombre' => $nombre]);
            }
            $persona = Persona::create(['dni' => fake()->unique()->numerify('#############'), 'primer_nombre' => 'Ana', 'primer_apellido' => 'Cruz']);
            $cliente = Cliente::create(['persona_id' => $persona->id]);
            $direccion = new DireccionCliente(['direccion' => 'Barrio El Centro', 'ciudad' => 'Choluteca']);
            $direccion->cliente_id = $cliente->id;
            $direccion->save();
            $pedido = Pedido::create([
                'codigo' => 'PED-'.str_pad((string) (Pedido::withTrashed()->count() + 1), 6, '0', STR_PAD_LEFT),
                'cliente_id' => $cliente->id,
                'tipo_entrega_id' => TipoEntrega::firstOrCreate(['nombre' => Pedido::DOMICILIO])->id,
                'empleado_id' => $this->usuario->empleado_id,
                'estado_pedido_id' => EstadoPedido::where('nombre', 'Preparando')->value('id'),
                'direccion_cliente_id' => $direccion->id,
                'fecha' => now(),
            ]);
            EntregaRuta::create(['ruta_id' => $rutaId, 'pedido_id' => $pedido->id]);
        })();

        return $pedido;
    }

    private function comoActor(\Closure $accion): void
    {
        Auth::setUser($this->usuario);
        $accion();
        Auth::forgetGuards();
    }

    /** @return array<string, mixed> */
    private function datos(array $cambios = []): array
    {
        return array_merge([
            'vehiculo_id' => $this->camion->id,
            'fecha' => today()->toDateString(),
            'observacion' => 'Zona norte',
            'conductor_id' => $this->rosa->id,
            'repartidores' => [$this->kevin->id],
        ], $cambios);
    }
}
