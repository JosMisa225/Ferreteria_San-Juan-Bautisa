<?php

namespace Tests\Feature\Productos;

use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductoWebTest extends TestCase
{
    use ConCatalogosDeProducto, RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->usuario = $this->crearUsuario();
        $this->crearCatalogos($this->administrador());
    }

    public function test_requiere_sesion(): void
    {
        $this->get('/productos')->assertRedirect(route('login'));
        $this->post('/productos', $this->datosProducto())->assertRedirect(route('login'));
        $this->assertSame(0, Producto::count());
    }

    public function test_listado_completo_y_parcial_ajax(): void
    {
        $this->crearProducto($this->usuario);
        $this->crearProducto($this->usuario, ['codigo' => 'FON-001', 'nombre' => 'Tubo PVC', 'categoria_id' => $this->fontaneria->id]);

        $this->actingAs($this->usuario)->get('/productos')
            ->assertOk()
            ->assertSee('data-list-form', false)
            ->assertSee('Martillo de uña')
            ->assertSee('Tubo PVC');

        // La búsqueda al escribir pide solo la parcial HTML (sin layout).
        $parcial = $this->actingAs($this->usuario)
            ->get('/productos?q=tubo', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertSee('Tubo PVC')
            ->assertDontSee('Martillo de uña');
        $this->assertStringNotContainsString('<html', $parcial->getContent());

        $this->actingAs($this->usuario)
            ->get('/productos?categoria_id='.$this->herramientas->id, ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertSee('Martillo de uña')
            ->assertDontSee('Tubo PVC');
    }

    public function test_paginacion_conserva_filtros(): void
    {
        foreach (range(1, 12) as $i) {
            $this->crearProducto($this->usuario, ['codigo' => "HER-{$i}", 'nombre' => "Llave {$i}"]);
        }

        $html = $this->actingAs($this->usuario)
            ->get('/productos?q=llave&per_page=10')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('q=llave', $html);
        $this->assertStringContainsString('per_page=10', $html);
        $this->assertStringContainsString('page=2', $html);
    }

    public function test_crear_muestra_errores_por_campo(): void
    {
        $this->actingAs($this->usuario)->get('/productos/create')->assertOk()->assertSee('Nuevo producto');

        $this->actingAs($this->usuario)->from('/productos/create')
            ->post('/productos', ['codigo' => ''])
            ->assertRedirect('/productos/create')
            ->assertSessionHasErrors(['nombre', 'categoria_id']);
    }

    public function test_crear_editar_eliminar_y_restaurar(): void
    {
        $this->actingAs($this->usuario)
            ->post('/productos', $this->datosProducto())
            ->assertRedirect()
            ->assertSessionHas('status');
        $producto = Producto::where('codigo', 'HE-0001')->firstOrFail();
        $this->assertSame($this->usuario->id, $producto->created_by);

        $this->actingAs($this->usuario)->get("/productos/{$producto->id}")->assertOk()->assertSee('Martillo de uña');
        $this->actingAs($this->usuario)->get("/productos/{$producto->id}/edit")->assertOk()->assertSee('HE-0001')->assertDontSee('name="codigo"', false);

        $this->actingAs($this->usuario)
            ->put("/productos/{$producto->id}", $this->datosProducto(['nombre' => 'Martillo grande']))
            ->assertRedirect(route('productos.show', $producto->id));
        $this->assertSame('Martillo grande', $producto->fresh()->nombre);
        $this->assertSame('HE-0001', $producto->fresh()->codigo, 'el código no cambia al editar con la misma categoría');

        $this->actingAs($this->usuario)->delete("/productos/{$producto->id}")->assertRedirect(route('productos.index'));
        $this->assertSoftDeleted($producto);
        $this->actingAs($this->usuario)->get('/productos?ver=eliminados')->assertSee('Restaurar');

        $this->actingAs($this->usuario)->post("/productos/{$producto->id}/restaurar")->assertRedirect();
        $this->assertNotSoftDeleted($producto);
    }

    public function test_nace_activo_aunque_se_envie_otro_estado_y_al_editar_si_se_cambia(): void
    {
        $this->actingAs($this->usuario)->post('/productos', $this->datosProducto(['estado_producto_id' => $this->descontinuado->id]))->assertSessionHasNoErrors();
        $producto = Producto::firstOrFail();
        $this->assertSame($this->activo->id, $producto->estado_producto_id);
        $this->assertSame('0.00', $producto->existencia);

        $this->get(route('productos.edit', $producto->id))->assertOk()->assertSee('name="estado_producto_id"', false);
        $this->put(route('productos.update', $producto->id), $this->datosProducto(['estado_producto_id' => $this->descontinuado->id]))->assertSessionHasNoErrors();
        $this->assertSame($this->descontinuado->id, $producto->refresh()->estado_producto_id);
    }

    public function test_marca_y_categoria_desde_el_dialogo_responden_json(): void
    {
        $this->actingAs($this->usuario)->postJson(route('marcas.store'), ['nombre' => 'Stanley'])
            ->assertCreated()->assertJsonPath('data.texto', 'Stanley')->assertJsonStructure(['data' => ['id', 'texto', 'detalle']]);
        $this->postJson(route('marcas.store'), ['nombre' => 'Stanley'])->assertUnprocessable()->assertJsonValidationErrors('nombre');
        $this->postJson(route('categorias.store'), ['nombre' => 'Pinturas'])->assertCreated()->assertJsonPath('data.texto', 'Pinturas');
    }
}
