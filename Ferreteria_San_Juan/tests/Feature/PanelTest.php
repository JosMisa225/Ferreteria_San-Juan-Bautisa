<?php

namespace Tests\Feature;

use App\Services\PedidoService;
use App\Services\RutaService;
use App\Services\VentaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Pedidos\ConPedidos;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use ConPedidos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->startOfMonth()->addDays(9)->setTime(20, 0)); // de noche: «hoy» sigue la hora de Honduras
        $this->prepararPedidos();
    }

    public function test_exige_sesion_o_token(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->getJson('/api/panel')->assertStatus(401);
    }

    public function test_panel_sin_movimientos(): void
    {
        $this->actingAs($this->usuario);
        $this->martillo->update(['existencia_minima' => 0]);
        $this->llave->update(['existencia_minima' => 0]);

        $this->get(route('dashboard'))->assertOk()
            ->assertSee('No hay un CAI vigente')
            ->assertSee('No hay pedidos pendientes.')
            ->assertSee('No hay rutas en curso ni programadas para hoy.')
            ->assertSee('Todos los productos están por encima de su mínimo.');
    }

    public function test_resume_ventas_pedidos_rutas_existencia_y_cai(): void
    {
        $this->crearCai($this->usuario, ['rango_final' => 500, 'fecha_limite_emision' => today()->addYear()->toDateString()]);

        // Cada venta: L 840.65. Una de ayer, una de hoy y una anulada hoy.
        $this->travel(-1)->days();
        $this->vender();
        $this->travel(1)->days();
        $this->vender();
        $anulada = $this->vender(['detalles' => [['producto_id' => $this->martillo->id, 'cantidad' => '1']]]);
        $this->comoActor($this->usuario, fn () => app(VentaService::class)->anular($anulada->id, 'Error de digitación'));

        $ruta = $this->crearRuta();
        $sinFecha = $this->comoActor($this->usuario, function () use ($ruta) {
            $pedidos = app(PedidoService::class);
            $linea = ['detalles' => [['producto_id' => $this->martillo->id, 'cantidad' => '1']]];
            $sinFecha = $pedidos->crear($this->datos($linea));
            $conFecha = $pedidos->crear($this->datos($linea + ['fecha_entrega_estimada' => now()->subHour()]));
            $cancelado = $pedidos->crear($this->datos($linea));
            $pedidos->cancelar($cancelado->id);
            foreach ([$sinFecha, $conFecha] as $pedido) {
                $pedidos->preparar($pedido->id);
                $pedidos->agregarARutaProgramada($pedido->id, $ruta->id);
            }
            app(RutaService::class)->iniciar($ruta->id);

            return $sinFecha;
        });
        $this->comoActor($this->bodega(), fn () => app(PedidoService::class)->entregar($sinFecha->id)); // genera una venta de L 213.33
        $this->comoActor($this->usuario, fn () => app(PedidoService::class)->crear($this->datos(['detalles' => [['producto_id' => $this->martillo->id, 'cantidad' => '1']]])));

        // Existencias: martillo 10-2-2-1-1 = 4 y llave 5-1.5-1.5 = 2; ambos con mínimo 5.
        Sanctum::actingAs($this->usuario);
        $this->getJson('/api/panel')->assertOk()
            ->assertJsonPath('data.ventas_hoy', ['cantidad' => 2, 'total' => '1053.98'])
            ->assertJsonPath('data.ventas_mes', ['cantidad' => 3, 'total' => '1894.63'])
            ->assertJsonPath('data.pedidos_pendientes.total', 2)
            ->assertJsonPath('data.pedidos_pendientes.primeros.0.codigo', 'PED-000002') // el que tiene fecha va primero
            ->assertJsonPath('data.pedidos_pendientes.primeros.1.codigo', 'PED-000004')
            ->assertJsonPath('data.rutas_del_dia.en_curso', 1)
            ->assertJsonPath('data.rutas_del_dia.primeras.0.pedidos', 2)
            ->assertJsonPath('data.rutas_del_dia.primeras.0.pedidos_pendientes', 1)
            ->assertJsonPath('data.productos_bajo_minimo.total', 2)
            ->assertJsonPath('data.productos_bajo_minimo.primeros.0.codigo', 'HER-002')
            ->assertJsonPath('data.aviso_cai', null);

        $this->actingAs($this->usuario)->get(route('dashboard'))->assertOk()
            ->assertSee('L 1,053.98')->assertSee('L 1,894.63 este mes')
            ->assertSee('Atrasado')->assertSee('1 de 2 pedidos por entregar')
            ->assertSee('Llave ajustable')->assertDontSee('CAI vigente');
    }

    public function test_avisa_cuando_el_cai_esta_por_terminar(): void
    {
        $this->crearCai($this->usuario); // solo 2 correlativos
        $this->actingAs($this->usuario)->get(route('dashboard'))->assertOk()->assertSee('Quedan 2 correlativos.');
    }
}
