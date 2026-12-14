<?php

namespace Tests\Feature\Productos;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\User;
use Database\Seeders\ProductosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ProductosSeederTest extends TestCase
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

    public function test_crea_76_productos_auditados_en_las_9_categorias(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@ferreteria.test')->firstOrFail();

        $this->assertSame(76, Producto::count());
        $this->assertSame(0, Producto::where('created_by', '!=', $admin->id)->count());
        // ProductosSeeder no inventa existencias: las pone InventarioInicialSeeder con su kardex.
        $this->assertSame(0, Producto::where('existencia', '!=', 0)->whereDoesntHave('movimientos')->count());
        Categoria::all()->each(fn ($c) => $this->assertGreaterThanOrEqual(5, $c->productos()->count(), $c->nombre));
        $this->assertSame(['EL-0012'], Producto::whereHas('estadoProducto', fn ($q) => $q->where('nombre', 'Descontinuado'))->pluck('codigo')->all());
        $this->assertFalse(Auth::check());
    }

    public function test_es_idempotente_incluso_con_productos_en_la_papelera(): void
    {
        $this->seed();
        Auth::setUser(User::firstOrFail());
        Producto::where('codigo', 'HE-0001')->firstOrFail()->delete();
        Auth::forgetGuards();

        $this->seed(ProductosSeeder::class);

        $this->assertSame(76, Producto::withTrashed()->count());
        $this->assertSame(75, Producto::count());
    }
}
