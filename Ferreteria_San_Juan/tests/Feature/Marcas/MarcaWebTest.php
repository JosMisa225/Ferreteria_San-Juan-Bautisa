<?php

namespace Tests\Feature\Marcas;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MarcaWebTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = $this->crearUsuario();
    }

    public function test_listado_alta_detalle_y_pestana_en_productos(): void
    {
        $this->actingAs($this->usuario)->get('/marcas')->assertOk()->assertSee('Nueva marca')->assertSee('No se encontraron marcas');
        $this->get('/productos')->assertSee(route('marcas.index'), false);

        $this->post('/marcas', ['nombre' => 'Sherwin-Williams'])
            ->assertRedirect(route('marcas.show', Marca::firstOrFail()->id));
        $this->get('/marcas?q=sherwin', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('Sherwin-Williams')->assertDontSee('<html', false);
        $this->get(route('marcas.edit', Marca::firstOrFail()->id))->assertOk()->assertSee('value="Sherwin-Williams"', false);
    }

    public function test_marcas_y_proveedores_no_se_relacionan(): void
    {
        Auth::setUser($this->usuario);
        $pintura = Categoria::create(['nombre' => 'Pintura']);
        $sherwin = Marca::create(['nombre' => 'Sherwin-Williams']);
        Auth::forgetGuards();

        // El proveedor solo surte por categoría: su formulario no pide marcas y las ignora.
        $this->actingAs($this->usuario)->get('/proveedores/create')->assertOk()->assertDontSee('Marcas que distribuye')->assertDontSee('data-name="marcas[]"', false);
        $this->post('/proveedores', [
            'razon_social' => 'Pinturas Tropicales', 'rtn' => '08019015000404', 'telefonos' => ['2239-4040'],
            'categorias' => [$pintura->id], 'marcas' => [$sherwin->id],
        ])->assertSessionHasNoErrors();
        $proveedor = Proveedor::firstOrFail();
        $this->get(route('proveedores.show', $proveedor->id))->assertOk()->assertSee('Pintura')->assertDontSee('Sherwin-Williams');

        // La marca es solo su nombre: sin proveedores en el formulario, el detalle ni el listado.
        $this->get('/marcas/create')->assertOk()->assertDontSee('¿Quién la distribuye?')->assertDontSee('data-name="proveedores[]"', false);
        $this->get(route('marcas.show', $sherwin->id))->assertOk()->assertDontSee('Distribuida por')->assertDontSee('Pinturas Tropicales');
        $this->get('/marcas')->assertOk()->assertDontSee('Distribuida por');
        $this->put(route('marcas.update', $sherwin->id), ['nombre' => 'Sherwin Williams', 'proveedores' => [$proveedor->id]])->assertSessionHasNoErrors();
        $this->assertSame('Sherwin Williams', $sherwin->fresh()->nombre);
        $this->assertFalse(Schema::hasTable('marca_proveedor'));
    }
}
