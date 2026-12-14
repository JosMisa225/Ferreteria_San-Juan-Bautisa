<?php

namespace Tests\Feature\Compras;

use App\Models\Compra;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** El Bodeguero recibe la mercadería: registra y consulta compras, pero no las edita ni elimina. */
class CompraBodegueroTest extends TestCase
{
    use ConDatosDeCompra;
    use RefreshDatabase;

    private User $bodeguero;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->prepararCompras($this->crearUsuario());
        $this->bodeguero = $this->crearUsuario(rol: Rol::BODEGUERO);
    }

    public function test_registra_y_consulta_sin_editar_ni_eliminar(): void
    {
        $this->actingAs($this->bodeguero)->get('/compras/create')->assertOk();
        $this->post('/compras', $this->datosCompra())->assertSessionHasNoErrors();
        $compra = Compra::firstOrFail();

        $this->get('/compras')->assertOk()->assertSee('Nueva compra')
            ->assertDontSee(route('compras.edit', $compra->id))->assertDontSee('Ver eliminados');
        $this->get(route('compras.show', $compra->id))->assertOk()
            ->assertDontSee(route('compras.edit', $compra->id))->assertDontSee(route('proveedores.show', $compra->proveedor_id));

        $this->get(route('compras.edit', $compra->id))->assertForbidden();
        $this->delete(route('compras.destroy', $compra->id))->assertForbidden();
        $this->assertNotSoftDeleted($compra);
    }
}
