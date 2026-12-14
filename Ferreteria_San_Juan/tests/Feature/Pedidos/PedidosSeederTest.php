<?php

namespace Tests\Feature\Pedidos;

use App\Models\MovimientoInventario;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OperacionesPruebaSeeder;
use Database\Seeders\PedidosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class PedidosSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_crea_11_pedidos_coherentes_y_no_duplica(): void
    {
        config(['ferreteria.admin' => [
            'usuario' => 'admin', 'email' => 'admin@ferreteria.test', 'password' => 'clave-de-prueba',
            'nombre' => 'Administrador', 'apellido' => 'del Sistema', 'dni' => '0801199900001',
        ]]);
        $this->seed([DatabaseSeeder::class, OperacionesPruebaSeeder::class]); // las operaciones van aparte
        $admin = User::where('email', 'admin@ferreteria.test')->firstOrFail();

        $pedidos = Pedido::with(['estado', 'detalles', 'ruta.estado'])->get();
        $this->assertSame(
            ['Recibido' => 2, 'Preparando' => 2, 'En ruta' => 1, 'Entregado' => 4, 'Cancelado' => 1, 'No recibido' => 1],
            collect(['Recibido', 'Preparando', 'En ruta', 'Entregado', 'Cancelado', 'No recibido'])
                ->mapWithKeys(fn ($e) => [$e => $pedidos->where('estado.nombre', $e)->count()])->all(),
        );
        $this->assertSame(0, Pedido::where('created_by', '!=', $admin->id)->count());
        $this->assertSame(2, $pedidos->filter->esDeMostrador()->count());
        foreach ($pedidos as $pedido) {
            $this->assertNotEmpty($pedido->detalles);
            $this->assertSame($pedido->tieneEstado('Entregado'), $pedido->fecha_entrega !== null);
            if ($pedido->tieneEstado('Entregado')) {
                $this->assertNotNull($pedido->venta_id);
            }
        }
        $this->assertSame('En curso', $pedidos->firstWhere('estado.nombre', 'En ruta')->ruta->estado->nombre);

        // El no recibido conserva su primer viaje y vuelve a salir mañana en otra ruta.
        $noRecibido = Pedido::with('entregas.resultado', 'ruta.estado')->get()->firstWhere(fn ($p) => $p->tieneEstado('No recibido'));
        $this->assertSame([null, 'No recibido'], $noRecibido->entregas->map(fn ($e) => $e->resultado?->nombre)->all());
        $this->assertSame('Programada', $noRecibido->ruta->estado->nombre);
        $this->assertNull($noRecibido->venta_id);

        // La existencia sigue siendo la suma de los movimientos.
        foreach (Producto::all() as $producto) {
            $suma = MovimientoInventario::with('tipo')->where('producto_id', $producto->id)->get()
                ->sum(fn ($m) => $m->tipo->naturaleza === 'entrada' ? (float) $m->cantidad : -(float) $m->cantidad);
            $this->assertEqualsWithDelta((float) $producto->existencia, $suma, 0.001, $producto->codigo);
        }
        $this->assertFalse(Auth::check());

        $this->seed(PedidosSeeder::class);
        $this->assertSame(11, Pedido::withTrashed()->count());
    }
}
