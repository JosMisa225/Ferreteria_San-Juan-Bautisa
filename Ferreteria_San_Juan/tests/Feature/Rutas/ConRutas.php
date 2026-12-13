<?php

namespace Tests\Feature\Rutas;

use App\Models\Cargo;
use App\Models\Empleado;
use App\Models\EstadoRuta;
use App\Models\RolRuta;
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

    private RolRuta $conductor;

    private RolRuta $repartidor;

    private function prepararRutas(): void
    {
        $this->travelTo(now()->setTime(20, 0)); // de noche: «hoy» debe seguir la hora de Honduras
        $this->usuario = $this->crearUsuario();
        $this->rosa = $this->crearUsuario()->empleado;
        $this->kevin = $this->crearUsuario()->empleado;
        $this->marvin = $this->crearUsuario()->empleado;

        $this->comoActor(function () {
            // Rosa y Marvin manejan; Kevin es repartidor (config/ferreteria.php: cargos por papel).
            $conductor = Cargo::firstOrCreate(['nombre' => 'Conductor']);
            $this->rosa->update(['cargo_id' => $conductor->id]);
            $this->marvin->update(['cargo_id' => $conductor->id]);
            $this->kevin->update(['cargo_id' => Cargo::firstOrCreate(['nombre' => 'Repartidor'])->id]);

            foreach (['Programada', 'En curso', 'Finalizada', 'Cancelada'] as $nombre) {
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
