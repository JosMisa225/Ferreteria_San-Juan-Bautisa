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
 * - Bodega prepara, asigna la ruta, la inicia y marca las entregas (la ruta se finaliza sola).
 * - En la ruta lo marca (entregado o no recibido) quien va en ella.
 * - Un retiro en tienda lo preparan y entregan el cajero o el bodeguero.
 */
class FlujoPorRolTest extends TestCase
{
    use ConPedidos, RefreshDatabase;

    private User $cajero;

    private User $bodeguero;

    private Empleado $repartidor;

    private Empleado $conductor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararPedidos();
        $this->cajero = $this->crearUsuario(rol: Rol::CAJERO);
        $this->bodeguero = $this->crearUsuario(rol: Rol::BODEGUERO);
        $this->repartidor = $this->crearUsuario()->empleado; // personal de la ruta: su cuenta no importa
        $this->conductor = $this->crearUsuario()->empleado; // la cuenta no importa: va como personal

        $this->comoActor($this->usuario, function () {
            $this->repartidor->update(['cargo_id' => Cargo::firstOrCreate(['nombre' => 'Ayudante'])->id]);
            $this->conductor->update(['cargo_id' => Cargo::firstOrCreate(['nombre' => 'Conductor'])->id]);
            foreach (['Conductor', 'Ayudante'] as $nombre) {
                RolRuta::firstOrCreate(['nombre' => $nombre]);
            }
        });
    }

    /** Ruta de hoy: maneja el conductor y va el repartidor. */
    private function ruta(): Ruta
    {
        return $this->comoActor($this->usuario, fn () => app(RutaService::class)->crear([
            'vehiculo_id' => app(VehiculoService::class)->crear([
                'tipo_vehiculo_id' => TipoVehiculo::firstOrCreate(['nombre' => 'Camión'])->id,
                'marca' => 'Isuzu', 'modelo' => 'NPR', 'placa' => 'HAB0001',
            ])->id,
            'fecha' => today()->toDateString(),
            'conductor_id' => $this->conductor->id,
            'ayudantes' => [$this->repartidor->id],
        ]));
    }

    /** Lo que envía el formulario de la ruta, con los pedidos que lleva. */
    private function formularioRuta(Ruta $ruta, array $pedidos): array
    {
        return [
            'vehiculo_id' => $ruta->vehiculo_id, 'fecha' => $ruta->fecha->toDateString(),
            'conductor_id' => $this->conductor->id, 'ayudantes' => [$this->repartidor->id], 'pedidos' => $pedidos,
        ];
    }

    private function pedidoDelCajero(array $datos): Pedido
    {
        $this->actingAs($this->cajero)->post(route('pedidos.store'), $datos)->assertSessionHasNoErrors();

        return Pedido::latest('id')->firstOrFail();
    }

    public function test_a_domicilio_el_cajero_lo_toma_y_bodega_lo_despacha_y_marca(): void
    {
        $pedido = $this->pedidoDelCajero($this->datos());
        $ver = route('pedidos.show', $pedido->id);

        // El cajero no prepara ni asigna ruta a un pedido a domicilio.
        $this->get($ver)->assertOk()->assertSee('bodega lo prepara')->assertDontSee('>Preparar<', false)->assertDontSee('Ruta de reparto');
        $this->post(route('pedidos.preparar', $pedido->id))->assertForbidden();
        $ruta = $this->ruta();
        $this->actingAs($this->cajero)->put(route('rutas.update', $ruta->id), $this->formularioRuta($ruta, [$pedido->id]))->assertForbidden();

        // Bodega prepara, agrega el pedido a la ruta (desde la ruta) e inicia; pero no marca la entrega.
        $this->actingAs($this->bodeguero)->post(route('pedidos.preparar', $pedido->id))->assertRedirect($ver);
        $this->get(route('rutas.edit', $ruta->id))->assertOk()->assertSee($pedido->codigo);
        $this->put(route('rutas.update', $ruta->id), $this->formularioRuta($ruta, [$pedido->id]))->assertSessionHasNoErrors();
        $this->post(route('rutas.iniciar', $ruta->id))->assertSessionHasNoErrors();
        // El cajero no marca entregas a domicilio.
        $this->actingAs($this->cajero)->post(route('pedidos.no-recibido', $pedido->id))->assertForbidden();

        // Al regresar, bodega marca lo que reportan los ayudantes, desde la ruta, y vuelve a ella.
        $verRuta = route('rutas.show', $ruta->id);
        $this->actingAs($this->bodeguero)->get($verRuta)->assertOk()->assertSee('PED-000001')->assertSee('Marcar no recibido')->assertSee('0 de 1');
        $this->post(route('pedidos.no-recibido', $pedido->id), ['observacion' => 'Nadie en casa', 'volver' => 'ruta'])
            ->assertRedirect($verRuta)->assertSessionHas('status', fn ($m) => str_contains($m, 'quedó finalizada'));
        // Era el único pedido: la ruta se finalizó sola, sin botón de finalizar. Se puede volver a enviar.
        $this->get($verRuta)->assertOk()->assertSee('Finalizada')->assertSee('Nadie en casa')->assertDontSee('Finalizar ruta');
        $this->assertSame('Finalizada', $ruta->fresh()->estado->nombre);
        $this->assertNotNull($ruta->fresh()->hora_regreso);
        $this->get($ver)->assertOk()->assertSee('No recibido')->assertSee('Viajes')->assertSee('agregarlo a otra ruta');
        $this->get(route('rutas.create'))->assertOk()->assertSee($pedido->codigo); // se vuelve a enviar desde una ruta nueva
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

    }

    public function test_una_ruta_sin_pedidos_no_sale(): void
    {
        $ruta = $this->ruta();
        $this->actingAs($this->bodeguero)->post(route('rutas.iniciar', $ruta->id))->assertSessionHasErrors('ruta');
        $this->get(route('rutas.show', $ruta->id))->assertOk()->assertSee('Asígnele pedidos');
        $this->assertSame('Programada', $ruta->fresh()->estado->nombre);
    }
}
