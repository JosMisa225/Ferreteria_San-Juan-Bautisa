<?php

namespace Tests\Feature\Productos;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/** La ficha del producto muestra los proveedores de su categoría y a quién se le compró por última vez. */
class ProductoProveedoresTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ferreteria.admin' => [
            'usuario' => 'admin', 'email' => 'admin@ferreteria.test', 'password' => 'clave-de-prueba',
            'nombre' => 'Administrador', 'apellido' => 'del Sistema', 'dni' => '0801199900001',
        ]]);
        $this->seed();
        $this->actingAs(User::where('email', 'admin@ferreteria.test')->firstOrFail());
    }

    private function ficha(string $codigo)
    {
        return $this->get(route('productos.show', Producto::where('codigo', $codigo)->value('id')))->assertOk();
    }

    public function test_muestra_los_proveedores_de_la_categoria_y_la_ultima_compra(): void
    {
        $this->ficha('HM-0001') // Herramientas manuales: tres proveedores la surten
            ->assertSee('Proveedores')
            ->assertSee('Distribuidora Ferretera del Sur S.A.')
            ->assertSee('Tornillos y Fijaciones del Pacífico S. de R.L.')
            ->assertSee('Agroferretería El Campo S.A.')
            ->assertDontSee('Seguridad Industrial Hondureña S.A.')
            ->assertSeeInOrder(['Última compra:', '12/12/2026', 'L 112.00', 'Tornillos y Fijaciones del Pacífico S. de R.L.', 'Última compra'])
            ->assertSee('Luis Ordóñez'); // contacto del teléfono
    }

    public function test_sin_compras_ni_proveedores(): void
    {
        $this->ficha('HE-0001')->assertSee('Distribuidora Ferretera del Sur S.A.')->assertDontSee('Última compra');

        Auth::setUser(User::firstOrFail());
        $categoria = Categoria::create(['nombre' => 'Ferretería de prueba']);
        Producto::where('codigo', 'HE-0001')->update(['categoria_id' => $categoria->id]);

        $this->ficha('HE-0001')->assertSee('Ningún proveedor surte la categoría Ferretería de prueba.');
    }
}
