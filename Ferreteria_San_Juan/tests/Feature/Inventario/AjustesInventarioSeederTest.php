<?php

namespace Tests\Feature\Inventario;

use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\User;
use Database\Seeders\AjustesInventarioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AjustesInventarioSeederTest extends TestCase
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

    private function ajustes()
    {
        return MovimientoInventario::with('tipo')->where('observacion', 'like', '%[Prueba]%');
    }

    public function test_crea_9_ajustes_coherentes(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@ferreteria.test')->firstOrFail();

        $ajustes = $this->ajustes()->get();
        $this->assertCount(9, $ajustes);
        $this->assertSame(7, $ajustes->filter(fn ($m) => $m->tipo->nombre === 'Ajuste negativo')->count());
        $this->assertTrue($ajustes->every(fn ($m) => $m->esAjusteManual() && $m->created_by === $admin->id));
        $this->assertSame('2026-12-13 16:45', $ajustes->max('fecha')->format('Y-m-d H:i'));
        $this->assertFalse(Auth::check());

        // Kardex y existencia siguen coincidiendo; nada quedó negativo.
        foreach (Producto::with('movimientos.tipo')->get() as $producto) {
            $saldo = $producto->movimientos->sum(fn ($m) => $m->cantidadConSigno());
            $this->assertEqualsWithDelta($saldo, (float) $producto->existencia, 0.001, $producto->codigo);
            $this->assertGreaterThanOrEqual(0, (float) $producto->existencia, $producto->codigo);
        }
        // Algunos quedan bajo su mínimo, para ver la existencia baja.
        $this->assertTrue(Producto::where('codigo', 'SE-0004')->firstOrFail()->bajoExistencia());
    }

    public function test_no_duplica_al_repetirse(): void
    {
        $this->seed();
        $antes = Producto::where('codigo', 'CO-0004')->value('existencia');

        $this->seed(AjustesInventarioSeeder::class);

        $this->assertSame(9, $this->ajustes()->count());
        $this->assertSame($antes, Producto::where('codigo', 'CO-0004')->value('existencia'));
    }
}
