<?php

namespace Tests\Feature\Pedidos;

use App\Models\Cargo;
use App\Models\Empleado;
use App\Models\Pedido;
use App\Models\Rol;
use App\Models\RolRuta;
use App\Models\Ruta;
use App\Models\TipoVehiculo;
use App\Models\User;
use App\Services\RutaService;
use App\Services\VehiculoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Quién hace cada paso de un pedido:
 * - El cajero toma el pedido; uno a domicilio lo prepara y lo asigna bodega.
 * - Bodega prepara, asigna la ruta, la inicia y la finaliza.
 * - En la ruta lo marca (entregado o no recibido) quien va en ella.
 * - Un retiro en tienda lo preparan y entregan el cajero o el bodeguero.
 */
class FlujoPorRolTest extends TestCase
{
    use ConPedidos, RefreshDatabase;

    private User $cajero;

    private User $bodeguero;

    private User $repartidor;

    private User $otroRepartidor;

    private Empleado $ayudante;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararPedidos();
        $this->cajero = $this->crearUsuario(rol: Rol::CAJERO);
        $this->bodeguero = $this->crearUsuario(rol: Rol::BODEGUERO);
        $this->repartidor = $this->crearUsuario(rol: Rol::REPARTIDOR);
        $this->otroRepartidor = $this->crearUsuario(rol: Rol::REPARTIDOR);
        $this->ayudante = $this->crearUsuario()->empleado; // la cuenta no importa: va como personal

        $this->comoActor($this->usuario, function () {
            $this->repartidor->empleado->update(['cargo_id' => Cargo::firstOrCreate(['nombre' => 'Repartidor'])->id]);
            $this->ayudante->update(['cargo_id' => Cargo::firstOrCreate(['nombre' => 'Ayudante'])->id]);
            foreach (['Conductor', 'Repartidor', 'Ayudante'] as $nombre) {
                RolRuta::firstOrCreate(['nombre' => $nombre]);
            }
        });
    }

    /** Ruta de hoy: el usuario de prueba maneja; van el repartidor y el ayudante. */
    private function ruta(): Ruta
    {
        return $this->comoActor($this->usuario, fn () => app(RutaService::class)->crear([
            'vehiculo_id' => app(VehiculoService::class)->crear([
                'tipo_vehiculo_id' => TipoVehiculo::firstOrCreate(['nombre' => 'Camión'])->id,
                'marca' => 'Isuzu', 'modelo' => 'NPR', 'placa' => 'HAB0001',
            ])->id,
            'fecha' => today()->toDateString(),
            'conductor_id' => $this->usuario->empleado_id,
            'repartidores' => [$this->repartidor->empleado_id, $this->ayudante->id],
        ]));
    }

    private function pedidoDelCajero(array $datos): Pedido
    {
        $this->actingAs($this->cajero)->post(route('pedidos.store'), $datos)->assertSessionHasNoErrors();

        return Pedido::latest('id')->firstOrFail();
    }

    public function test_a_domicilio_el_cajero_lo_toma_bodega_lo_despacha_y_el_repartidor_lo_marca(): void
    {
        $pedido = $this->pedidoDelCajero($this->datos());
        $ver = route('pedidos.show', $pedido->id);

        // El cajero no prepara ni asigna ruta a un pedido a domicilio.
        $this->get($ver)->assertOk()->assertSee('bodega lo prepara')->assertDontSee('>Preparar<', false)->assertDontSee('Ruta de reparto');
        $this->post(route('pedidos.preparar', $pedido->id))->assertForbidden();
        $ruta = $this->ruta();
        $this->actingAs($this->cajero)->put(route('pedidos.ruta', $pedido->id), ['ruta_id' => $ruta->id])->assertForbidden();

        // El ayudante va como ayudante, no como repartidor.
        $this->assertSame('Ayudante', $ruta->personal()->where('empleado_id', $this->ayudante->id)->first()->rol->nombre);

        // Bodega prepara, asigna e inicia; pero no marca la entrega.
        $this->actingAs($this->bodeguero)->post(route('pedidos.preparar', $pedido->id))->assertRedirect($ver);
        $this->put(route('pedidos.ruta', $pedido->id), ['ruta_id' => $ruta->id])->assertSessionHasNoErrors();
        $this->post(route('rutas.iniciar', $ruta->id))->assertSessionHasNoErrors();
        $this->post(route('pedidos.entregar', $pedido->id))->assertForbidden();
        $this->get(route('rutas.show', $ruta->id))->assertOk()->assertDontSee('Marcar no recibido');

        // Otro repartidor no marca pedidos de una ruta en la que no va.
        $respuesta = $this->actingAs($this->otroRepartidor)->post(route('pedidos.no-recibido', $pedido->id));
        $this->assertContains($respuesta->status(), [403, 404]);

        // El repartidor marca desde la ruta y vuelve a ella.
        $verRuta = route('rutas.show', $ruta->id);
        $this->actingAs($this->repartidor)->get($verRuta)->assertOk()->assertSee('PED-000001')->assertSee('Marcar no recibido')->assertSee('0 de 1');
        $this->post(route('pedidos.no-recibido', $pedido->id), ['observacion' => 'Nadie en casa', 'volver' => 'ruta'])
            ->assertRedirect($verRuta)->assertSessionHas('status');
        $this->get($verRuta)->assertOk()->assertSee('De regreso')->assertSee('Nadie en casa')->assertDontSee('Finalizar ruta');

        // Bodega finaliza la ruta y puede volver a enviarlo.
        $this->actingAs($this->bodeguero)->post(route('rutas.finalizar', $ruta->id))->assertSessionHasNoErrors();
        $this->assertSame('Finalizada', $ruta->fresh()->estado->nombre);
        $this->get($ver)->assertOk()->assertSee('No recibido')->assertSee('Viajes')->assertSee('Ruta de reparto');
        $this->assertNull($pedido->fresh()->venta_id);
    }

    public function test_un_retiro_en_tienda_lo_preparan_y_entregan_cajero_o_bodeguero(): void
    {
        $delCajero = $this->pedidoDelCajero($this->datosRetiro());
        $this->post(route('pedidos.preparar', $delCajero->id))->assertSessionHasNoErrors();
        $this->post(route('pedidos.entregar', $delCajero->id))->assertSessionHasNoErrors();
        $this->assertTrue($delCajero->fresh()->tieneEstado('Entregado'));

        $deBodega = $this->pedidoDelCajero($this->datosRetiro(['detalles' => [['producto_id' => $this->martillo->id, 'cantidad' => '1']]]));
        $this->actingAs($this->bodeguero)->post(route('pedidos.preparar', $deBodega->id))->assertSessionHasNoErrors();
        $this->post(route('pedidos.entregar', $deBodega->id))->assertSessionHasNoErrors();
        $this->assertTrue($deBodega->fresh()->tieneEstado('Entregado'));

        // El repartidor no entrega en tienda.
        $tercero = $this->pedidoDelCajero($this->datosRetiro(['detalles' => [['producto_id' => $this->martillo->id, 'cantidad' => '1']]]));
        $this->post(route('pedidos.preparar', $tercero->id))->assertSessionHasNoErrors();
        $respuesta = $this->actingAs($this->repartidor)->post(route('pedidos.entregar', $tercero->id));
        $this->assertContains($respuesta->status(), [403, 404]);
    }

    public function test_una_ruta_sin_pedidos_no_sale(): void
    {
        $ruta = $this->ruta();
        $this->actingAs($this->bodeguero)->post(route('rutas.iniciar', $ruta->id))->assertSessionHasErrors('ruta');
        $this->get(route('rutas.show', $ruta->id))->assertOk()->assertSee('Asígnele pedidos');
        $this->assertSame('Programada', $ruta->fresh()->estado->nombre);
    }
}
