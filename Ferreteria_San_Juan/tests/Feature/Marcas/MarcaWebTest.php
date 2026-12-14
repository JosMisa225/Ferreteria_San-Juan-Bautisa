<?php

namespace Tests\Feature\Marcas;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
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

    public function test_el_proveedor_marca_las_marcas_que_distribuye(): void
    {
        Auth::setUser($this->usuario);
        $pintura = Categoria::create(['nombre' => 'Pintura']);
        $sherwin = Marca::create(['nombre' => 'Sherwin-Williams']);
        Marca::create(['nombre' => 'Truper']);
        Auth::forgetGuards();

        $this->actingAs($this->usuario)->get('/proveedores/create')->assertSee('Marcas que distribuye')->assertSee('data-name="marcas[]"', false);
        $this->post('/proveedores', [
            'razon_social' => 'Pinturas Tropicales', 'rtn' => '08019015000404', 'telefonos' => ['2239-4040'],
            'categorias' => [$pintura->id], 'marcas' => [$sherwin->id],
        ])->assertSessionHasNoErrors();

        $proveedor = Proveedor::firstOrFail();
        $this->assertSame(['Sherwin-Williams'], $proveedor->marcas->pluck('nombre')->all());
        $this->get(route('marcas.show', $sherwin->id))->assertSee('Pinturas Tropicales');
        $this->get('/marcas?proveedor_id='.$proveedor->id)->assertSee('Sherwin-Williams')->assertDontSee('>Truper<', false);

        // Al editar el proveedor, la marca aparece como etiqueta; quitarlas todas las desvincula.
        $this->get(route('proveedores.edit', $proveedor->id))->assertSee('name="marcas[]" value="'.$sherwin->id.'"', false);
        $this->put(route('proveedores.update', $proveedor->id), [
            'razon_social' => 'Pinturas Tropicales', 'rtn' => '08019015000404', 'telefonos' => ['2239-4040'],
            'categorias' => [$pintura->id], 'marcas' => '',
        ])->assertSessionHasNoErrors();
        $this->assertCount(0, $proveedor->fresh()->marcas);
    }

    public function test_la_marca_elige_sus_proveedores(): void
    {
        Auth::setUser($this->usuario);
        $pintura = Categoria::create(['nombre' => 'Pintura']);
        Auth::forgetGuards();
        $this->actingAs($this->usuario)->post('/proveedores', [
            'razon_social' => 'Pinturas Tropicales', 'rtn' => '08019015000404', 'telefonos' => ['2239-4040'], 'categorias' => [$pintura->id],
        ])->assertSessionHasNoErrors();
        $proveedor = Proveedor::firstOrFail();

        $this->get('/marcas/create')->assertOk()->assertSee('¿Quién la distribuye?')->assertSee('data-name="proveedores[]"', false);
        $this->post('/marcas', ['nombre' => 'Sherwin-Williams', 'proveedores' => [$proveedor->id]])->assertSessionHasNoErrors();
        $marca = Marca::firstOrFail();
        $this->assertSame([$proveedor->id], $marca->proveedores->pluck('id')->all());
        $this->get(route('proveedores.show', $proveedor->id))->assertSee('Sherwin-Williams');

        // Renombrar sin enviar proveedores no los toca; enviar vacío los quita.
        $this->put(route('marcas.update', $marca->id), ['nombre' => 'Sherwin Williams'])->assertSessionHasNoErrors();
        $this->assertCount(1, $marca->fresh()->proveedores);
        $this->put(route('marcas.update', $marca->id), ['nombre' => 'Sherwin Williams', 'proveedores' => ''])->assertSessionHasNoErrors();
        $this->assertCount(0, $marca->fresh()->proveedores);

        $this->post('/marcas', ['nombre' => 'Truper', 'proveedores' => [999]])->assertSessionHasErrors('proveedores.0');
    }
}
