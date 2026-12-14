<?php

namespace Tests\Feature\Productos;

use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductoApiTest extends TestCase
{
    use ConCatalogosDeProducto, RefreshDatabase;

    private User $a;

    private User $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->a = $this->crearUsuario();
        $this->b = $this->crearUsuario();
        $this->crearCatalogos($this->administrador());
    }

    public function test_sin_token_responde_401_y_no_escribe(): void
    {
        $this->getJson('/api/productos')->assertStatus(401);
        $this->postJson('/api/productos', $this->datosProducto())->assertStatus(401);

        $this->assertSame(0, Producto::withTrashed()->count());
    }

    public function test_crear_asigna_auditoria_del_token_e_ignora_campos_protegidos(): void
    {
        Sanctum::actingAs($this->a);

        $respuesta = $this->postJson('/api/productos', $this->datosProducto([
            'created_by' => $this->b->id,
            'existencia' => 999,
            'codigo' => 'HOLA',
        ]));

        $respuesta->assertCreated()
            ->assertJsonPath('data.codigo', 'HE-0001')
            ->assertJsonPath('data.categoria.nombre', 'Herramientas')
            ->assertJsonPath('data.existencia', '0.00')
            ->assertJsonPath('data.created_by', $this->a->id)
            ->assertJsonPath('data.bajo_existencia', true);
    }

    public function test_sugiere_el_codigo_segun_la_categoria(): void
    {
        Sanctum::actingAs($this->a);
        $categoria = $this->herramientas; // «Herramientas» → prefijo HE
        $this->assertSame('HE', $categoria->prefijo);

        $this->getJson('/api/productos/siguiente-codigo?categoria_id='.$categoria->id)->assertOk()->assertJsonPath('codigo', 'HE-0001');

        // El servidor asigna el siguiente; un código enviado se ignora.
        $this->postJson('/api/productos', $this->datosProducto(['codigo' => 'HE-0007']))->assertCreated()->assertJsonPath('data.codigo', 'HE-0001');
        $this->postJson('/api/productos', $this->datosProducto(['nombre' => 'Otro']))->assertCreated()->assertJsonPath('data.codigo', 'HE-0002');
        $this->getJson('/api/productos/siguiente-codigo?categoria_id='.$categoria->id)->assertJsonPath('codigo', 'HE-0003');

        $this->getJson('/api/productos/siguiente-codigo?categoria_id=999')->assertUnprocessable();
    }

    public function test_validaciones_responden_422(): void
    {
        Sanctum::actingAs($this->a);

        $this->postJson('/api/productos', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nombre', 'categoria_id', 'unidad_medida_id', 'precio_venta', 'existencia_minima'])
            ->assertJsonMissingValidationErrors(['estado_producto_id']); // al crear nace Activo

        $this->postJson('/api/productos', $this->datosProducto(['precio_venta' => -1, 'categoria_id' => 999999]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['precio_venta', 'categoria_id']);
    }

    public function test_el_codigo_es_fijo_y_cambia_solo_con_la_categoria(): void
    {
        Sanctum::actingAs($this->a);
        $id = $this->postJson('/api/productos', $this->datosProducto())->assertCreated()->json('data.id');

        // Editar con la misma categoría no lo cambia, aunque se envíe otro.
        $this->putJson("/api/productos/{$id}", $this->datosProducto(['nombre' => 'Martillo', 'codigo' => 'HOLA']))
            ->assertOk()->assertJsonPath('data.codigo', 'HE-0001');

        // Otra categoría: recibe el siguiente de la nueva.
        $this->assertSame('FO', $this->fontaneria->prefijo);
        $this->putJson("/api/productos/{$id}", $this->datosProducto(['categoria_id' => $this->fontaneria->id]))
            ->assertOk()->assertJsonPath('data.codigo', 'FO-0001');

        // Un código que no es de su categoría (datos antiguos) se corrige al guardar.
        Producto::whereKey($id)->update(['codigo' => 'HOLA']);
        $this->putJson("/api/productos/{$id}", $this->datosProducto(['categoria_id' => $this->fontaneria->id]))
            ->assertOk()->assertJsonPath('data.codigo', 'FO-0001');

        // La papelera cuenta: su número no se reutiliza.
        $this->deleteJson("/api/productos/{$id}")->assertNoContent();
        $this->getJson('/api/productos/siguiente-codigo?categoria_id='.$this->fontaneria->id)->assertJsonPath('codigo', 'FO-0002');
    }

    public function test_no_acepta_categoria_borrada_suavemente(): void
    {
        $this->comoActor($this->a, fn () => $this->fontaneria->delete());
        Sanctum::actingAs($this->a);

        $this->postJson('/api/productos', $this->datosProducto(['categoria_id' => $this->fontaneria->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('categoria_id');
    }

    public function test_ciclo_completo_con_auditoria_a_b(): void
    {
        Sanctum::actingAs($this->a);
        $id = $this->postJson('/api/productos', $this->datosProducto())->json('data.id');

        Sanctum::actingAs($this->b);
        $this->putJson("/api/productos/{$id}", $this->datosProducto(['precio_venta' => '199.99']))
            ->assertOk()
            ->assertJsonPath('data.precio_venta', '199.99')
            ->assertJsonPath('data.updated_by', $this->b->id);

        Sanctum::actingAs($this->a);
        $this->deleteJson("/api/productos/{$id}")->assertNoContent()->assertContent('');

        $borrado = Producto::withTrashed()->findOrFail($id);
        $this->assertSame($this->a->id, $borrado->created_by);
        $this->assertSame($this->b->id, $borrado->updated_by);
        $this->assertSame($this->a->id, $borrado->deleted_by);
        $this->assertNotNull($borrado->deleted_at);

        $this->getJson("/api/productos/{$id}")->assertNotFound();
        $this->getJson('/api/productos')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/productos?ver=eliminados')->assertJsonPath('meta.total', 1);

        Sanctum::actingAs($this->b);
        $this->postJson("/api/productos/{$id}/restaurar")
            ->assertOk()
            ->assertJsonPath('data.deleted_by', null)
            ->assertJsonPath('data.deleted_at', null)
            ->assertJsonPath('data.updated_by', $this->b->id);
    }

    public function test_inexistente_responde_404(): void
    {
        Sanctum::actingAs($this->a);

        $this->getJson('/api/productos/999999')->assertNotFound();
        $this->putJson('/api/productos/999999', $this->datosProducto())->assertNotFound();
        $this->deleteJson('/api/productos/999999')->assertNotFound();
        $this->postJson('/api/productos/999999/restaurar')->assertNotFound();
    }

    public function test_no_restaura_si_su_categoria_esta_eliminada(): void
    {
        $producto = $this->crearProducto($this->a);
        $this->comoActor($this->a, function () use ($producto) {
            $producto->delete();
            $this->herramientas->delete();
        });
        Sanctum::actingAs($this->a);

        $this->postJson("/api/productos/{$producto->id}/restaurar")
            ->assertStatus(422)
            ->assertJsonValidationErrors('producto');
    }

    public function test_listado_busca_filtra_y_pagina_conservando_parametros(): void
    {
        foreach (range(1, 12) as $i) {
            $this->crearProducto($this->a, ['codigo' => sprintf('HER-%03d', $i), 'nombre' => "Llave {$i}"]);
        }
        $this->crearProducto($this->a, [
            'codigo' => 'FON-001', 'nombre' => 'Tubo PVC', 'marca_id' => null, 'modelo' => null,
            'categoria_id' => $this->fontaneria->id, 'estado_producto_id' => $this->descontinuado->id,
            'existencia_minima' => '0',
        ]);
        Sanctum::actingAs($this->a);

        // Paginación con per_page y enlaces que conservan los filtros.
        $pagina = $this->getJson('/api/productos?categoria_id='.$this->herramientas->id.'&per_page=10')
            ->assertOk()
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonCount(10, 'data');
        $this->assertStringContainsString('categoria_id='.$this->herramientas->id, $pagina->json('links.next'));
        $this->assertStringContainsString('per_page=10', $pagina->json('links.next'));

        // Búsqueda por código, nombre y marca.
        $this->getJson('/api/productos?q=FON')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/productos?q=tubo')->assertJsonPath('data.0.codigo', 'FON-001');
        $this->getJson('/api/productos?q=truper')->assertJsonPath('meta.total', 12);

        // Filtros aislados y combinados con búsqueda.
        $this->getJson('/api/productos?estado_producto_id='.$this->descontinuado->id)->assertJsonPath('meta.total', 1);
        $this->getJson('/api/productos?stock=bajo')->assertJsonPath('meta.total', 13);
        $this->getJson('/api/productos?q=llave&categoria_id='.$this->fontaneria->id)->assertJsonPath('meta.total', 0);

        // Parámetros inválidos.
        $this->getJson('/api/productos?per_page=1000')->assertStatus(422)->assertJsonValidationErrors('per_page');
    }
}
