<?php

namespace Tests\Feature\Inventario;

use App\Models\MovimientoInventario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Compras\ConDatosDeCompra;
use Tests\TestCase;

class InventarioWebTest extends TestCase
{
    use ConDatosDeCompra;
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->usuario = $this->crearUsuario();
        $this->prepararCompras($this->usuario);
    }

    public function test_requiere_sesion(): void
    {
        $this->get('/inventario')->assertRedirect(route('login'));
        $this->post('/inventario', [])->assertRedirect(route('login'));
    }

    public function test_ajuste_desde_el_formulario(): void
    {
        $this->actingAs($this->usuario)->get("/inventario/create?producto_id={$this->martillo->id}")->assertOk()
            ->assertSee('¿Cuántos hay realmente?')->assertSee('Según el sistema')->assertSee('Merma o desperdicio');

        $this->post('/inventario', [
            'producto_id' => $this->martillo->id, 'existencia_real' => '9', 'motivo' => 'Producto dañado', 'detalle' => 'Martillo roto',
        ])->assertRedirect(route('inventario.index', ['producto_id' => $this->martillo->id]))->assertSessionHas('status');
        $this->assertSame('9.00', $this->existencia($this->martillo));

        $this->get("/inventario?producto_id={$this->martillo->id}")->assertOk()
            ->assertSee('Saldo')->assertSee('Martillo roto')->assertSee('Existencia actual');
    }

    public function test_errores_por_campo(): void
    {
        $this->actingAs($this->usuario)->from('/inventario/create')
            ->post('/inventario', ['producto_id' => $this->llave->id, 'existencia_real' => '5', 'motivo' => 'Otro'])
            ->assertRedirect('/inventario/create')->assertSessionHasErrors(['detalle']);
        $this->from('/inventario/create')
            ->post('/inventario', ['producto_id' => $this->llave->id, 'existencia_real' => '5', 'motivo' => 'Conteo físico'])
            ->assertRedirect('/inventario/create')->assertSessionHasErrors(['existencia_real']);
    }

    public function test_edita_elimina_restaura_y_protege_otros_origenes(): void
    {
        $this->actingAs($this->usuario);
        $ajuste = MovimientoInventario::where('producto_id', $this->martillo->id)->firstOrFail(); // inventario inicial

        $this->get(route('inventario.edit', $ajuste->id))->assertOk();
        $this->put(route('inventario.update', $ajuste->id), ['observacion' => 'Inventario inicial corregido'])
            ->assertRedirect(route('inventario.show', $ajuste->id));

        $this->get('/inventario?q=corregido', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('Inventario inicial corregido')->assertDontSee('<html', false);

        $this->delete(route('inventario.destroy', $ajuste->id))->assertRedirect(route('inventario.index'));
        $this->assertSame('0.00', $this->existencia($this->martillo));
        $this->get('/inventario?ver=eliminados')->assertSee('Restaurar');
        $this->post(route('inventario.restore', $ajuste->id))->assertRedirect(route('inventario.show', $ajuste->id));
        $this->assertSame('10.00', $this->existencia($this->martillo));

        $this->post('/compras', $this->datosCompra());
        $deCompra = MovimientoInventario::whereNotNull('compra_id')->firstOrFail();
        $this->get(route('inventario.edit', $deCompra->id))->assertRedirect(route('inventario.show', $deCompra->id))
            ->assertSessionHasErrors('movimiento');
        $this->get(route('inventario.show', $deCompra->id))->assertOk()->assertDontSee('Editar motivo');
    }
}
