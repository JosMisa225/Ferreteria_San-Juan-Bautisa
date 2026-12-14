<?php

namespace Tests\Feature\Categorias;

use App\Models\Categoria;
use App\Models\EstadoProducto;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Models\User;
use App\Services\ProveedorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Panel de categorías (web y API) y buscador de marcas del formulario de producto. */
class CategoriaTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = $this->crearUsuario();
    }

    private function producto(Categoria $categoria, string $codigo, ?Marca $marca = null): Producto
    {
        Auth::setUser($this->usuario);
        $producto = Producto::create([
            'codigo' => $codigo, 'nombre' => 'Producto '.$codigo, 'marca_id' => $marca?->id,
            'categoria_id' => $categoria->id,
            'unidad_medida_id' => UnidadMedida::firstOrCreate(['nombre' => 'Unidad', 'abreviatura' => 'u'])->id,
            'estado_producto_id' => EstadoProducto::firstOrCreate(['nombre' => 'Activo'])->id,
            'precio_venta' => 100, 'existencia_minima' => 1,
        ]);
        Auth::forgetGuards();

        return $producto;
    }

    public function test_api_crea_con_prefijo_automatico_o_propio_y_no_repite(): void
    {
        Sanctum::actingAs($this->usuario);
        $this->postJson('/api/categorias', ['nombre' => '  Fontanería '])->assertCreated()
            ->assertJsonPath('data.nombre', 'Fontanería')->assertJsonPath('data.prefijo', 'FO');
        $this->postJson('/api/categorias', ['nombre' => 'Pintura', 'prefijo' => 'pin'])->assertCreated()->assertJsonPath('data.prefijo', 'PIN');

        $this->postJson('/api/categorias', ['nombre' => 'fontanería'])->assertJsonValidationErrors('nombre');
        $this->postJson('/api/categorias', ['nombre' => 'Jardín', 'prefijo' => 'fo'])->assertJsonValidationErrors('prefijo');
        $this->postJson('/api/categorias', ['nombre' => 'Jardín', 'prefijo' => '1A'])->assertJsonValidationErrors('prefijo');
        $this->postJson('/api/categorias', ['nombre' => '123'])->assertJsonValidationErrors('nombre');
        $this->getJson('/api/categorias?q=pin')->assertJsonPath('meta.total', 1);
    }

    public function test_con_productos_no_cambia_prefijo_ni_se_elimina(): void
    {
        Sanctum::actingAs($this->usuario);
        $id = $this->postJson('/api/categorias', ['nombre' => 'Herramientas'])->json('data.id');
        $this->putJson("/api/categorias/$id", ['nombre' => 'Herramientas manuales', 'prefijo' => 'HM'])->assertOk()
            ->assertJsonPath('data.prefijo', 'HM'); // sin productos sí cambia

        $producto = $this->producto(Categoria::find($id), 'HM-0001');
        Sanctum::actingAs($this->usuario);
        $this->putJson("/api/categorias/$id", ['nombre' => 'Herramientas', 'prefijo' => 'HE'])->assertJsonValidationErrors('prefijo');
        $this->putJson("/api/categorias/$id", ['nombre' => 'Herramientas', 'prefijo' => 'HM'])->assertOk(); // el mismo sí
        $this->deleteJson("/api/categorias/$id")->assertJsonValidationErrors('categoria');

        $producto->delete();
        $this->deleteJson("/api/categorias/$id")->assertNoContent();
        $this->postJson('/api/categorias', ['nombre' => 'Herramientas'])->assertJsonValidationErrors(['nombre' => 'papelera']);
        $this->postJson("/api/categorias/$id/restaurar")->assertOk();
    }

    public function test_pantallas_y_pestana_en_productos(): void
    {
        $this->actingAs($this->usuario)->get(route('categorias.index'))->assertOk()->assertSee('Nueva categoría');
        $this->get(route('productos.index'))->assertSee(route('categorias.index'), false);
        $this->post(route('categorias.store'), ['nombre' => 'Electricidad'])->assertSessionHasNoErrors();
        $categoria = Categoria::sole();
        $this->get(route('categorias.show', $categoria->id))->assertOk()->assertSee('EL-0001')->assertSee('no tiene productos');
        $this->get(route('categorias.edit', $categoria->id))->assertOk()->assertDontSee('readonly', false);

        $this->producto($categoria, 'EL-0001');
        $this->actingAs($this->usuario)->get(route('categorias.edit', $categoria->id))->assertOk()->assertSee('Fijo: ya hay productos');

        // El bodeguero no administra categorías.
        $this->actingAs($this->crearUsuario(rol: 'Bodeguero'))->get(route('categorias.index'))->assertForbidden();
    }

    public function test_buscador_de_marcas_en_el_formulario_de_producto(): void
    {
        Auth::setUser($this->usuario);
        $truper = Marca::create(['nombre' => 'Truper']);
        Marca::create(['nombre' => 'DeWalt']);
        $producto = $this->producto(Categoria::create(['nombre' => 'Herramientas']), 'HE-0001', $truper);

        $this->actingAs($this->usuario)->getJson(route('buscar.marcas', ['q' => 'tru']))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.texto', 'Truper')->assertJsonPath('data.0.detalle', '1 producto');
        $this->getJson(route('buscar.marcas'))->assertJsonCount(2, 'data')->assertJsonPath('data.0.texto', 'DeWalt');
        $this->get(route('productos.edit', $producto->id))->assertOk()->assertSee('data-buscador', false)->assertSee('value="Truper"', false);
        // Marca y categoría nuevas se registran en un diálogo, sin salir del producto.
        $this->get(route('productos.create'))->assertOk()->assertSee('data-nuevo="categoria"', false)->assertSee('data-nuevo="marca"', false)
            ->assertSee('data-dialogo-rapido="marca"', false)->assertDontSee('name="estado_producto_id"', false);
    }

    public function test_la_categoria_elige_sus_proveedores_y_no_tiene_boton_de_productos(): void
    {
        $servicio = app(ProveedorService::class);
        Auth::login($this->usuario);
        $uno = $servicio->crear(['razon_social' => 'Ferretera Uno', 'rtn' => '08019015555511', 'categorias' => []]);
        $dos = $servicio->crear(['razon_social' => 'Ferretera Dos', 'rtn' => '08019015555512', 'categorias' => []]);

        $this->actingAs($this->usuario)->get(route('categorias.create'))->assertOk()->assertSee('data-seleccion-multiple', false);
        $this->post(route('categorias.store'), ['nombre' => 'Pinturas', 'proveedores' => [$uno->id, $dos->id]])->assertSessionHasNoErrors();
        $categoria = Categoria::sole();
        $this->assertEqualsCanonicalizing([$uno->id, $dos->id], $categoria->proveedores->pluck('id')->all());

        // Vacío (solo el campo oculto) quita todos; sin el campo no cambia.
        $this->put(route('categorias.update', $categoria->id), ['nombre' => 'Pinturas', 'proveedores' => ''])->assertSessionHasNoErrors();
        $this->assertCount(0, $categoria->refresh()->proveedores);

        $this->get(route('categorias.show', $categoria->id))->assertOk()->assertDontSee('Ver sus productos');
    }
}
