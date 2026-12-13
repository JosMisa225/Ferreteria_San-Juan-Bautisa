<?php

namespace Tests\Feature\Pedidos;

use App\Models\Pedido;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PedidoWebTest extends TestCase
{
    use ConPedidos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararPedidos();
    }

    public function test_invitado_va_al_login(): void
    {
        $this->get(route('pedidos.index'))->assertRedirect(route('login'));
        $this->post(route('pedidos.store'), $this->datos())->assertRedirect(route('login'));
    }

    public function test_ciclo_completo_a_domicilio_en_pantalla(): void
    {
        $ruta = $this->crearRuta();
        $this->actingAs($this->usuario)->get(route('pedidos.create'))->assertOk()
            ->assertSee('Primero elija el cliente')->assertSee('Nuevo cliente')->assertDontSee('Canal');

        $datos = $this->datos(['observacion' => 'Portón azul']);
        $datos['detalles'][] = ['producto_id' => '', 'cantidad' => ''];
        $this->post(route('pedidos.store'), $datos)->assertSessionHasNoErrors();
        $pedido = Pedido::sole();
        $this->assertSame(2, $pedido->detalles()->count());
        $ver = route('pedidos.show', $pedido->id);

        $this->get($ver)->assertOk()->assertSee('Portón azul')->assertSee('L 920.65')->assertSee('RUT-000001');
        $this->get(route('pedidos.edit', $pedido->id))->assertOk()->assertSee('Portón azul');
        $this->put(route('pedidos.update', $pedido->id), $this->datos())->assertRedirect($ver);
        $this->put(route('pedidos.ruta', $pedido->id), ['ruta_id' => $ruta->id])->assertRedirect($ver);
        $this->post(route('pedidos.preparar', $pedido->id))->assertRedirect($ver);
        $this->get(route('pedidos.edit', $pedido->id))->assertRedirect($ver)->assertSessionHasErrors('pedido');
        $this->get($ver)->assertOk()->assertSee('bodega inicia la ruta RUT-000001')->assertSee('Volver a recibido');
        $this->get(route('rutas.show', $ruta->id))->assertOk()->assertSee('PED-000001');
        $this->get(route('inventario.index'))->assertOk()->assertSee($ver);

        $this->post(route('rutas.iniciar', $ruta->id))->assertSessionHasNoErrors();
        // Solo el repartidor marca la entrega; el administrador ya no ve los botones.
        $this->get($ver)->assertOk()->assertDontSee('Marcar entregado');
        $this->post(route('pedidos.entregar', $pedido->id))->assertForbidden();
        $this->actingAs($this->repartidor())->get($ver)->assertOk()->assertSee('Marcar entregado')->assertSee('No recibido');
        $this->post(route('pedidos.entregar', $pedido->id))->assertRedirect($ver)->assertSessionHas('status');
        $this->actingAs($this->usuario)->get(route('rutas.show', $ruta->id))->assertOk()->assertSee('De regreso')->assertSee('Finalizar ruta');
        $venta = $pedido->fresh()->venta_id;
        $this->get($ver)->assertOk()->assertSee('Cobrado al entregar')->assertDontSee('Marcar entregado');
        $this->get(route('ventas.show', $venta))->assertOk()->assertSee('PED-000001')->assertDontSee('Programar entrega');
    }

    public function test_el_error_de_una_linea_conserva_su_fila(): void
    {
        $crear = route('pedidos.create');
        $this->actingAs($this->usuario)->from($crear)->post(route('pedidos.store'), $this->datos(['detalles' => [
            0 => ['producto_id' => '', 'cantidad' => ''],
            3 => ['producto_id' => $this->martillo->id, 'cantidad' => '0'],
        ]]))->assertRedirect($crear)->assertSessionHasErrors('detalles.3.cantidad');
        $this->get($crear)->assertOk()->assertSee('name="detalles[3][cantidad]"', false)->assertSee('name="detalles[4][cantidad]"', false);
    }

    public function test_programar_entrega_desde_la_venta(): void
    {
        $venta = $this->vender();
        $crear = route('pedidos.create', ['venta' => $venta->id]);
        $this->actingAs($this->usuario)->get(route('ventas.show', $venta->id))->assertOk()->assertSee('Programar entrega');
        $this->get($crear)->assertOk()->assertSee('por entregar: 1.5')->assertDontSee('Pagará con');

        $datos = fn ($martillos, $llaves) => [
            'venta_id' => $venta->id,
            'tipo_entrega_id' => $this->datos()['tipo_entrega_id'],
            'direccion_cliente_id' => $this->casa->id,
            'fecha_entrega_estimada' => now()->addDay()->format('Y-m-d\TH:i'),
            'detalles' => [
                $this->martillo->id => ['producto_id' => $this->martillo->id, 'cantidad' => $martillos],
                $this->llave->id => ['producto_id' => $this->llave->id, 'cantidad' => $llaves],
            ],
        ];
        $this->from($crear)->followingRedirects()->post(route('pedidos.store'), $datos('0', '9'))
            ->assertOk()->assertSee('Solo faltan por entregar 1.5.');
        $this->from($crear)->post(route('pedidos.store'), $datos('0', ''))->assertSessionHasErrors('detalles');

        $this->post(route('pedidos.store'), $datos('0', '1.5'))->assertSessionHasNoErrors();
        $pedido = Pedido::sole();
        $this->assertSame(1, $pedido->detalles()->count());
        $this->get(route('pedidos.edit', $pedido->id))->assertOk()->assertSee('por entregar: 2 ')->assertSee('por entregar: 1.5 ');
        $this->put(route('pedidos.update', $pedido->id), $datos('2', '1.5'))->assertSessionHasNoErrors();

        // Ya no queda nada por entregar.
        $this->get($crear)->assertRedirect(route('ventas.show', $venta->id))->assertSessionHasErrors('venta');
        // La venta muestra qué llevó cada entrega.
        $this->get(route('ventas.show', $venta->id))->assertOk()->assertDontSee('Programar entrega')
            ->assertSee('Entregas')->assertSee('1.5 ')->assertSee('· '.$this->llave->nombre, false);
        $this->post(route('ventas.anular', $venta->id), ['motivo' => 'Cliente devolvió todo'])->assertSessionHasErrors('venta');
    }

    public function test_listado_parcial_y_papelera(): void
    {
        $this->actingAs($this->usuario)->post(route('pedidos.store'), $this->datos());
        $pedido = Pedido::sole();

        $this->get(route('pedidos.index', ['q' => 'María']))->assertOk()->assertSee('PED-000001')->assertSee('920.65');
        $this->get(route('pedidos.index', ['q' => 'nadie']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('No se encontraron pedidos')->assertDontSee('<html', false);

        $cliente = route('clientes.show', $this->cliente->id);
        $this->from($cliente)->followingRedirects()->delete(route('clientes.destroy', $this->cliente->id))
            ->assertSee('tiene pedidos pendientes de entrega');

        $this->delete(route('pedidos.destroy', $pedido->id))->assertRedirect(route('pedidos.index'));
        $this->get(route('pedidos.index', ['ver' => 'eliminados']))->assertSee('Restaurar');
        $this->post(route('pedidos.restore', $pedido->id))->assertRedirect(route('pedidos.show', $pedido->id));
        $this->post(route('pedidos.cancelar', $pedido->id))->assertSessionHasNoErrors();
        $this->get(route('pedidos.show', $pedido->id))->assertOk()->assertDontSee('Guardar ruta');
    }

    public function test_nueva_direccion_desde_el_dialogo_responde_json(): void
    {
        $this->actingAs($this->usuario)->postJson(route('direcciones.store'), ['cliente_id' => $this->cliente->id])
            ->assertUnprocessable()->assertJsonValidationErrors(['direccion', 'ciudad']);

        $id = $this->postJson(route('direcciones.store'), [
            'cliente_id' => $this->cliente->id, 'direccion' => 'Colonia Los Pinos', 'ciudad' => 'Choluteca',
        ])->assertCreated()->assertJsonPath('data.cliente.id', $this->cliente->id)->json('data.id');

        // Al volver con error, el formulario trae solo las direcciones del cliente elegido.
        $this->from(route('pedidos.create'))->post(route('pedidos.store'), ['cliente_id' => $this->cliente->id])
            ->assertRedirect(route('pedidos.create'));
        $this->get(route('pedidos.create'))->assertSee('<option value="'.$id.'"', false)->assertSee('Colonia Los Pinos');
    }
}
