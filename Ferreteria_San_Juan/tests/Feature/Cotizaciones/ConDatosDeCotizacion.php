<?php

namespace Tests\Feature\Cotizaciones;

use App\Models\Cliente;
use App\Models\EstadoCotizacion;
use App\Models\Persona;
use App\Models\Producto;
use App\Models\User;
use Tests\Feature\Productos\ConCatalogosDeProducto;

/**
 * Estados, un cliente y dos productos para las pruebas de cotizaciones.
 */
trait ConDatosDeCotizacion
{
    use ConCatalogosDeProducto;

    protected Cliente $cliente;

    protected Producto $martillo;

    protected Producto $llave;

    protected function prepararDatos(User $actor): void
    {
        $this->crearCatalogos($actor);
        $this->comoActor($actor, function () {
            foreach (['Pendiente', 'Aprobada', 'Rechazada', 'Vencida', 'Convertida'] as $nombre) {
                EstadoCotizacion::create(['nombre' => $nombre]);
            }
            $persona = Persona::create(['dni' => '0601199500101', 'primer_nombre' => 'María', 'primer_apellido' => 'Rodríguez', 'fecha_nacimiento' => '1990-01-01']);
            $this->cliente = Cliente::create(['persona_id' => $persona->id]);
        });
        $this->martillo = $this->crearProducto($actor);
        $this->llave = $this->crearProducto($actor, ['codigo' => 'HER-002', 'nombre' => 'Llave ajustable', 'precio_venta' => '240.00']);
    }

    protected function estado(string $nombre): EstadoCotizacion
    {
        return EstadoCotizacion::where('nombre', $nombre)->firstOrFail();
    }

    /** @return array<string, mixed> */
    protected function datosCotizacion(array $cambios = []): array
    {
        return array_merge([
            'cliente_id' => $this->cliente->id,
            'fecha' => '2026-12-12',
            'fecha_vencimiento' => '2026-12-27',
            'observacion' => 'Entrega en obra',
            'detalles' => [
                ['producto_id' => $this->martillo->id, 'cantidad' => '2', 'precio_unitario' => '185.50'],
                ['producto_id' => $this->llave->id, 'cantidad' => '1.5', 'precio_unitario' => '240.00'],
            ],
        ], $cambios);
    }
}
