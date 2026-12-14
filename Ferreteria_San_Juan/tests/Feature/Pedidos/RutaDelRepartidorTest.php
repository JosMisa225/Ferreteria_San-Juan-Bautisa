<?php

namespace Tests\Feature\Pedidos;

use App\Models\Pedido;
use App\Services\DireccionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Una ruta lleva pedidos de una sola ciudad, y el repartidor marca sus
 * entregas desde su panel (rutas.index con rol Repartidor).
 */
class RutaDelRepartidorTest extends TestCase
{
    use ConPedidos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->prepararPedidos();
    }

    private function pedido(array $cambios = []): Pedido
    {
        $this->actingAs($this->usuario)->post(route('pedidos.store'), $this->datos($cambios))->assertSessionHasNoErrors();

        return Pedido::latest('id')->firstOrFail();
    }

    public function test_una_ruta_lleva_pedidos_de_una_sola_ciudad(): void
    {
        $ruta = $this->crearRuta();
        $choluteca = $this->pedido();
        $sanLorenzo = $this->pedido(['cliente_id' => $this->otroCliente->id, 'direccion_cliente_id' => $this->otraCasa->id]);
        // Misma ciudad escrita distinto: cuenta como la misma.
        $otraDireccion = $this->comoActor($this->usuario, fn () => app(DireccionService::class)
            ->crear(['cliente_id' => $this->cliente->id, 'direccion' => 'Colonia Las Palmas', 'ciudad' => ' CHOLUTECA ']));
        $tambienCholuteca = $this->pedido(['direccion_cliente_id' => $otraDireccion->id]);

        $this->put(route('pedidos.ruta', $choluteca->id), ['ruta_id' => $ruta->id])->assertSessionHasNoErrors();
        $this->put(route('pedidos.ruta', $sanLorenzo->id), ['ruta_id' => $ruta->id])
            ->assertSessionHasErrors(['ruta_id' => "La ruta {$ruta->codigo} va a Choluteca y este pedido es para San Lorenzo. Una ruta lleva pedidos de una sola ciudad: elija otra ruta o cree una nueva."]);
        $this->put(route('pedidos.ruta', $tambienCholuteca->id), ['ruta_id' => $ruta->id])->assertSessionHasNoErrors();
        $this->assertSame(2, $ruta->entregas()->count());

        // En el detalle, la ruta de otra ciudad sale deshabilitada.
        $this->get(route('pedidos.show', $sanLorenzo->id))->assertOk()->assertSee('(otra ciudad)')->assertSee('este va a San Lorenzo');

        // Tampoco se puede mover a otra ciudad un pedido que ya va en la ruta.
        $lejos = $this->comoActor($this->usuario, fn () => app(DireccionService::class)
            ->crear(['cliente_id' => $this->cliente->id, 'direccion' => 'Barrio Abajo', 'ciudad' => 'San Lorenzo']));
        $this->actingAs($this->usuario)->put(route('pedidos.update', $choluteca->id), $this->datos(['direccion_cliente_id' => $lejos->id]))
            ->assertSessionHasErrors('direccion_cliente_id');

        $this->getJson('/api/pedidos/catalogos')->assertJsonPath('data.rutas_programadas.0.ciudad', 'Choluteca');
    }

    public function test_el_repartidor_marca_sus_entregas_desde_su_panel(): void
    {
        $ruta = $this->crearRuta();
        $pedido = $this->pedido();
        $this->put(route('pedidos.ruta', $pedido->id), ['ruta_id' => $ruta->id]);
        $this->post(route('pedidos.preparar', $pedido->id));
        $this->post(route('rutas.iniciar', $ruta->id))->assertSessionHasNoErrors();

        $repartidor = $this->repartidor();
        $this->actingAs($repartidor)->get(route('rutas.index'))->assertOk()
            ->assertSee('Mis rutas')->assertSee('En camino')->assertSee('Por salir')->assertSee('Historial')
            ->assertSee($pedido->codigo)->assertSee('Entregado')->assertSee('value="mis-rutas"', false)
            ->assertDontSee('disponibles'); // sin el personal libre del día

        $this->post(route('pedidos.entregar', $pedido->id), ['volver' => 'mis-rutas'])
            ->assertRedirect(route('rutas.index').'#ruta-'.$ruta->id);
        $this->get(route('rutas.index'))->assertOk()->assertSee('Ya marcaron todos los pedidos')->assertSee('Ya marcados (1)');
    }

    public function test_el_repartidor_no_ve_existencias_en_el_inicio(): void
    {
        $this->actingAs($this->repartidor())->get(route('dashboard'))->assertOk()
            ->assertDontSee('Poca existencia')->assertDontSee('Productos con poca existencia')
            ->assertDontSee('href="'.route('pedidos.index').'"', false)->assertSee('Ver mis rutas');
        $this->getJson('/api/panel')->assertOk()->assertJsonPath('data.productos_bajo_minimo', null);

        $this->actingAs($this->usuario)->get(route('dashboard'))->assertSee('Productos con poca existencia');
    }
}
