<?php

namespace Tests\Feature\Ventas;

use App\Models\Cotizacion;
use App\Models\Factura;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\InventarioInicialSeeder;
use Database\Seeders\OperacionesPruebaSeeder;
use Database\Seeders\VentasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class VentasSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ferreteria.admin' => [
            'usuario' => 'admin', 'email' => 'admin@ferreteria.test', 'password' => 'clave-de-prueba',
            'nombre' => 'Administrador', 'apellido' => 'del Sistema', 'dni' => '0801199900001',
        ]]);
    }

    public function test_crea_inventario_inicial_y_10_ventas_coherentes(): void
    {
        $this->seed([DatabaseSeeder::class, OperacionesPruebaSeeder::class]); // las operaciones van aparte
        $admin = User::where('email', 'admin@ferreteria.test')->firstOrFail();

        $this->assertSame(76, MovimientoInventario::where('observacion', 'Inventario inicial de prueba')->count()); // inventario inicial de los 76 productos
        $this->assertSame(13, Venta::count()); // 10 + las 3 que generan los pedidos entregados de PedidosSeeder
        $this->assertSame(3, Venta::whereNull('cliente_id')->count());
        $this->assertSame(3, Venta::whereNotNull('cotizacion_id')->count());
        $this->assertSame(3, Cotizacion::whereHas('estado', fn ($q) => $q->where('nombre', 'Vendida'))->count());
        $this->assertSame(1, Venta::whereHas('estado', fn ($q) => $q->where('nombre', 'Anulada'))->count());
        $this->assertSame(13, Factura::count());
        $this->assertSame(13, Factura::max('correlativo'));
        $this->assertSame('2026-12-11', substr(Venta::whereDoesntHave('pedidos')->max('fecha'), 0, 10)); // las de PedidosSeeder usan la fecha actual
        $this->assertSame(0, Venta::where('created_by', '!=', $admin->id)->count());
        $this->assertFalse(Auth::check());

        // Kardex y existencia coinciden en cada producto.
        foreach (Producto::with('movimientos.tipo')->get() as $producto) {
            $saldo = $producto->movimientos->sum(fn ($m) => ($m->tipo->esEntrada() ? 1 : -1) * (float) $m->cantidad);
            $this->assertEqualsWithDelta($saldo, (float) $producto->existencia, 0.001, $producto->codigo);
        }
        // Total = subtotal + 15 %.
        foreach (Venta::all() as $venta) {
            $this->assertSame(round((float) $venta->subtotal * 0.15, 2), (float) $venta->impuesto);
        }
    }

    public function test_no_duplica_al_repetirse(): void
    {
        $this->seed([DatabaseSeeder::class, OperacionesPruebaSeeder::class]); // las operaciones van aparte

        $this->seed([InventarioInicialSeeder::class, VentasSeeder::class]);

        $this->assertSame(13, Venta::count()); // 10 + las 3 que generan los pedidos entregados de PedidosSeeder
        $this->assertSame(76, MovimientoInventario::where('observacion', 'Inventario inicial de prueba')->count());
    }
}
