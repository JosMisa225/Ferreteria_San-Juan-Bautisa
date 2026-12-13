<?php

namespace Tests\Feature\Compras;

use App\Models\Compra;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompraWebTest extends TestCase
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
        $this->get('/compras')->assertRedirect(route('login'));
        $this->post('/compras', [])->assertRedirect(route('login'));
    }

    public function test_registra_desde_el_formulario_con_filas_vacias(): void
    {
        $this->actingAs($this->usuario)->get('/compras/create')->assertOk()
            ->assertSee(route('buscar.proveedores'))->assertSee('name="detalles[0][costo_unitario]"', false);

        $datos = $this->datosCompra();
        $datos['fecha'] = now()->subHour()->format('Y-m-d\TH:i'); // formato de datetime-local
        $datos['detalles'][] = ['producto_id' => '', 'cantidad' => '', 'costo_unitario' => ''];

        $this->post('/compras', $datos)->assertRedirect(route('compras.show', Compra::firstOrFail()->id))->assertSessionHas('status');
        $compra = Compra::firstOrFail();
        $this->assertCount(2, $compra->detalles);

        $this->get(route('compras.show', $compra->id))->assertOk()->assertSee('000-001-01-00000001')->assertSee('L 3,085.00');
    }

    public function test_errores_por_linea(): void
    {
        $this->actingAs($this->usuario)->from('/compras/create')
            ->post('/compras', $this->datosCompra(['detalles' => [['producto_id' => $this->martillo->id, 'cantidad' => '', 'costo_unitario' => '10']]]))
            ->assertRedirect('/compras/create')->assertSessionHasErrors(['detalles.0.cantidad']);
    }

    public function test_edita_elimina_y_restaura(): void
    {
        $this->actingAs($this->usuario)->post('/compras', $this->datosCompra());
        $compra = Compra::firstOrFail();

        $this->get(route('compras.edit', $compra->id))->assertOk()->assertSee('value="000-001-01-00000001"', false);
        $this->put(route('compras.update', $compra->id), [
            'numero_factura_proveedor' => '000-001-01-00000009', 'fecha' => now()->format('Y-m-d\TH:i'), 'observacion' => '',
        ])->assertRedirect(route('compras.show', $compra->id));
        $this->assertSame('000-001-01-00000009', $compra->fresh()->numero_factura_proveedor);

        $this->get('/compras?q=truper', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('000-001-01-00000009')->assertDontSee('<html', false);

        $this->delete(route('compras.destroy', $compra->id))->assertRedirect(route('compras.index'));
        $this->assertSame('10.00', $this->existencia($this->martillo));
        $this->get('/compras?ver=eliminados')->assertSee('Restaurar');
        $this->post(route('compras.restore', $compra->id))->assertRedirect(route('compras.show', $compra->id));
        $this->assertSame('30.00', $this->existencia($this->martillo));
    }
}
