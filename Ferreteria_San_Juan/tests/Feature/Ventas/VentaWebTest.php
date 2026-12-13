<?php

namespace Tests\Feature\Ventas;

use App\Models\Cotizacion;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VentaWebTest extends TestCase
{
    use ConDatosDeVenta;
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->usuario = $this->crearUsuario();
        $this->prepararVentas($this->usuario);
    }

    public function test_requiere_sesion(): void
    {
        $this->get('/ventas')->assertRedirect(route('login'));
        $this->post('/ventas', [])->assertRedirect(route('login'));
    }

    public function test_registra_venta_ignorando_filas_vacias_y_avisa_factura(): void
    {
        $this->crearCai($this->usuario);
        $datos = $this->datosVenta();
        $datos['cliente_id'] = '';
        $datos['detalles'][] = ['producto_id' => '', 'cantidad' => ''];

        $respuesta = $this->actingAs($this->usuario)->post('/ventas', $datos);

        $venta = Venta::firstOrFail();
        $respuesta->assertRedirect(route('ventas.show', $venta->id))
            ->assertSessionHas('status', 'Venta registrada. Factura 000-001-01-00000001.');
        $this->assertCount(2, $venta->detalles);

        $this->get(route('ventas.show', $venta->id))->assertOk()
            ->assertSee('Consumidor final')->assertSee('L 109.65')->assertSee('L 840.65');
    }

    public function test_formulario_y_error_de_existencia_por_linea(): void
    {
        $this->actingAs($this->usuario)->get('/ventas/create')->assertOk()
            ->assertSee('data-form-venta', false)->assertSee(route('buscar.productos'))->assertSee('data-nuevo-cliente', false);

        $this->from('/ventas/create')->post('/ventas', $this->datosVenta(['detalles' => [
            ['producto_id' => $this->llave->id, 'cantidad' => '50'],
        ]]))->assertRedirect('/ventas/create')->assertSessionHasErrors('detalles.0.cantidad');
    }

    public function test_convertir_desde_la_cotizacion(): void
    {
        $this->actingAs($this->usuario)->post('/cotizaciones', $this->datosCotizacion());
        $cotizacion = Cotizacion::firstOrFail();

        $this->get(route('cotizaciones.show', $cotizacion->id))->assertSee('Convertir en venta');

        $this->post('/ventas', ['cotizacion_id' => $cotizacion->id, 'metodo_pago_id' => $this->efectivo->id, 'monto_recibido' => '100000'])
            ->assertRedirect(route('ventas.show', Venta::firstOrFail()->id));

        $this->get(route('cotizaciones.show', $cotizacion->id))
            ->assertDontSee('Convertir en venta')->assertSee('Convertida en la');
    }

    public function test_editar_cobro_anular_eliminar_y_listado_parcial(): void
    {
        $this->actingAs($this->usuario)->post('/ventas', $this->datosVenta());
        $venta = Venta::firstOrFail();

        $this->get(route('ventas.show', $venta->id))->assertOk()->assertSee(route('ventas.edit', $venta->id));
        $this->get(route('ventas.edit', $venta->id))->assertOk()->assertSee('Observación');
        $this->put(route('ventas.update', $venta->id), [
            'metodo_pago_id' => $venta->metodo_pago_id, 'monto_recibido' => '5000', 'observacion' => 'Cliente frecuente',
        ])->assertRedirect(route('ventas.show', $venta->id));
        $this->get(route('ventas.show', $venta->id))->assertSee('Cliente frecuente');

        $this->get('/ventas?q='.$venta->id, ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('Efectivo')->assertDontSee('<html', false);

        $this->post(route('ventas.anular', $venta->id), ['motivo' => ''])->assertSessionHasErrors('motivo');
        $this->from(route('ventas.show', $venta->id))->followingRedirects()
            ->post(route('ventas.anular', $venta->id), ['motivo' => ''])
            ->assertSee('data-abrir-al-cargar', false)->assertSee('motivo de la anulación');
        $this->post(route('ventas.anular', $venta->id), ['motivo' => 'Producto equivocado'])->assertRedirect(route('ventas.show', $venta->id));
        $this->get(route('ventas.show', $venta->id))->assertSee('Motivo: Producto equivocado');
        $this->assertDatabaseHas('anulaciones_venta', ['venta_id' => $venta->id, 'motivo' => 'Producto equivocado', 'created_by' => $this->usuario->id]);
        $this->delete(route('ventas.destroy', $venta->id))->assertRedirect(route('ventas.index'));
        $this->get('/ventas?ver=eliminados')->assertSee('Restaurar');
    }
}
