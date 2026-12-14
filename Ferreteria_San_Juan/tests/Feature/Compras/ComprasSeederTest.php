<?php

namespace Tests\Feature\Compras;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Telefono;
use App\Models\User;
use Database\Seeders\ComprasSeeder;
use Database\Seeders\ProveedoresSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ComprasSeederTest extends TestCase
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

    public function test_crea_9_proveedores_y_10_compras_coherentes(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@ferreteria.test')->firstOrFail();

        $this->assertSame(9, Proveedor::count());
        // Cada proveedor surte al menos una categoría (17 en total) y casi todos anotan a quién se llama en sus teléfonos.
        $this->assertSame(17, DB::table('categoria_proveedor')->count());
        $this->assertSame(10, Telefono::whereNotNull('empresa_id')->whereNotNull('contacto')->count());
        $this->assertSame(['Construcción'], Proveedor::whereHas('empresa', fn ($e) => $e->where('rtn', '08019015000202'))
            ->firstOrFail()->categorias->pluck('nombre')->all());
        // Inversiones Pacífico es cliente y proveedor con la misma empresa.
        $this->assertSame(1, Proveedor::whereIn('empresa_id', Cliente::whereNotNull('empresa_id')->pluck('empresa_id'))->count());

        $this->assertSame(10, Compra::count());
        $this->assertSame(29, MovimientoInventario::whereNotNull('compra_id')->count());
        $this->assertSame('2026-12-13', substr(Compra::max('fecha'), 0, 10));
        $this->assertSame(0, Compra::where('created_by', '!=', $admin->id)->count());
        $this->assertSame(0, Proveedor::where('created_by', '!=', $admin->id)->count());
        $this->assertFalse(Auth::check());

        // Kardex y existencia siguen coincidiendo en cada producto.
        foreach (Producto::with('movimientos.tipo')->get() as $producto) {
            $saldo = $producto->movimientos->sum(fn ($m) => ($m->tipo->esEntrada() ? 1 : -1) * (float) $m->cantidad);
            $this->assertEqualsWithDelta($saldo, (float) $producto->existencia, 0.001, $producto->codigo);
        }
    }

    public function test_no_duplica_al_repetirse(): void
    {
        $this->seed();

        $this->seed([ProveedoresSeeder::class, ComprasSeeder::class]);

        $this->assertSame(9, Proveedor::count());
        $this->assertSame(17, DB::table('categoria_proveedor')->count());
        $this->assertSame(10, Compra::count());
    }
}
