<?php

namespace Tests\Feature\Marcas;

use App\Models\Categoria;
use App\Models\EstadoProducto;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MarcaApiTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = $this->crearUsuario();
        Sanctum::actingAs($this->usuario);
    }

    public function test_crea_renombra_y_no_repite_nombres(): void
    {
        $id = $this->postJson('/api/marcas', ['nombre' => '  Black  &  Decker '])->assertCreated()
            ->assertJsonPath('data.nombre', 'Black & Decker')->assertJsonPath('data.created_by', $this->usuario->id)
            ->json('data.id');

        $this->postJson('/api/marcas', ['nombre' => 'black & decker'])->assertUnprocessable()->assertJsonValidationErrors('nombre');
        $this->postJson('/api/marcas', ['nombre' => '---'])->assertUnprocessable()->assertJsonValidationErrors('nombre');
        $this->postJson('/api/marcas', ['nombre' => '3M'])->assertCreated();

        $this->putJson("/api/marcas/{$id}", ['nombre' => 'Black & Decker'])->assertOk(); // la misma, sin chocar consigo
        $this->putJson("/api/marcas/{$id}", ['nombre' => '3m'])->assertUnprocessable()->assertJsonValidationErrors('nombre');

        $this->getJson('/api/marcas?q=black')->assertJsonPath('meta.total', 1);
    }

    public function test_no_se_elimina_si_la_usan_productos_y_se_restaura(): void
    {
        Auth::setUser($this->usuario);
        $marca = Marca::create(['nombre' => 'Truper']);
        $producto = Producto::create([
            'codigo' => 'HE-0001', 'nombre' => 'Martillo', 'marca_id' => $marca->id,
            'categoria_id' => Categoria::create(['nombre' => 'Herramientas'])->id,
            'unidad_medida_id' => UnidadMedida::create(['nombre' => 'Unidad', 'abreviatura' => 'u'])->id,
            'estado_producto_id' => EstadoProducto::create(['nombre' => 'Activo'])->id,
            'precio_venta' => 100, 'existencia_minima' => 1,
        ]);
        Auth::forgetGuards();
        Sanctum::actingAs($this->usuario);

        $this->getJson("/api/marcas/{$marca->id}")->assertOk()->assertJsonPath('data.productos', 1);
        $this->deleteJson("/api/marcas/{$marca->id}")->assertUnprocessable()->assertJsonValidationErrors('marca');

        // Un producto sin marca (como la arena) es válido.
        $this->comoActor(fn () => $producto->update(['marca_id' => null]));
        $this->deleteJson("/api/marcas/{$marca->id}")->assertNoContent();
        $this->getJson('/api/marcas?ver=eliminados')->assertJsonPath('meta.total', 1);
        $this->postJson('/api/marcas', ['nombre' => 'truper'])->assertUnprocessable()->assertJsonValidationErrors('nombre');
        $this->postJson("/api/marcas/{$marca->id}/restaurar")->assertOk()->assertJsonPath('data.deleted_by', null);
    }

    public function test_solo_el_administrador(): void
    {
        Sanctum::actingAs($this->crearUsuario(rol: 'Bodeguero'));
        $this->getJson('/api/marcas')->assertForbidden();
        $this->postJson('/api/marcas', ['nombre' => 'Truper'])->assertForbidden();
    }

    private function comoActor(callable $accion): mixed
    {
        try {
            Auth::setUser($this->usuario);

            return $accion();
        } finally {
            Auth::forgetGuards();
            Sanctum::actingAs($this->usuario);
        }
    }
}
