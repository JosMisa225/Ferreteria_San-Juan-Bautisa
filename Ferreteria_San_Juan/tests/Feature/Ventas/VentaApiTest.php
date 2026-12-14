<?php

namespace Tests\Feature\Ventas;

use App\Models\Cotizacion;
use App\Models\MovimientoInventario;
use App\Models\User;
use App\Models\Venta;
use App\Services\CotizacionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VentaApiTest extends TestCase
{
    use ConDatosDeVenta;
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = $this->crearUsuario();
        $this->prepararVentas($this->usuario);
    }

    private function vender(array $cambios = []): array
    {
        Sanctum::actingAs($this->usuario);

        return $this->postJson('/api/ventas', $this->datosVenta($cambios))->assertCreated()->json('data');
    }

    private function cotizar(): Cotizacion
    {
        return $this->comoActor($this->usuario, fn () => app(CotizacionService::class)->crear($this->datosCotizacion([
            'detalles' => [['producto_id' => $this->martillo->id, 'cantidad' => '3']],
        ])));
    }

    public function test_requiere_token(): void
    {
        $this->getJson('/api/ventas')->assertUnauthorized();
        $this->postJson('/api/ventas', [])->assertUnauthorized();
    }

    public function test_venta_directa_calcula_isv_descuenta_inventario_y_audita(): void
    {
        $data = $this->vender([
            'detalles' => [
                // El precio enviado se ignora: se cobra el precio de venta vigente.
                ['producto_id' => $this->martillo->id, 'cantidad' => '2', 'precio_unitario' => '1'],
                ['producto_id' => $this->llave->id, 'cantidad' => '1.5'],
            ],
            'created_by' => 999,
            'empleado_id' => 999,
            'total' => '1.00',
        ]);

        $this->assertNull($data['cliente']); // consumidor final
        $this->assertSame('731.00', $data['subtotal']); // 2×185.50 + 1.5×240
        $this->assertSame('109.65', $data['impuesto']); // 15 %
        $this->assertSame('840.65', $data['total']);
        $this->assertSame('Pagada', $data['estado']['nombre']);
        $this->assertSame('185.50', $data['detalles'][0]['precio_unitario']);
        $this->assertSame($this->usuario->empleado_id, $data['empleado']['id']);
        $this->assertSame($this->usuario->id, $data['created_by']);
        $this->assertNull($data['factura']); // no hay CAI

        $this->assertSame('8.00', $this->existencia($this->martillo));
        $this->assertSame('3.50', $this->existencia($this->llave));
        $salidas = MovimientoInventario::where('venta_id', $data['id'])->get();
        $this->assertCount(2, $salidas);
        $this->assertTrue($salidas->every(fn ($m) => $m->created_by === $this->usuario->id && $m->empleado_id === $this->usuario->empleado_id));
    }

    public function test_emite_factura_con_correlativo_del_cai_vigente(): void
    {
        $this->crearCai($this->usuario, ['codigo' => 'CAI-VENCIDO', 'fecha_limite_emision' => now()->subDay()->toDateString(), 'punto_emision' => '009']);
        $this->crearCai($this->usuario);
        $uno = ['detalles' => [['producto_id' => $this->martillo->id, 'cantidad' => '1']]];

        $this->assertSame('000-001-01-00000001', $this->vender($uno)['factura']['numero']);
        $this->assertSame('000-001-01-00000002', $this->vender($uno)['factura']['numero']);
        // Rango agotado (1..2): la venta se registra sin factura.
        $this->assertNull($this->vender($uno)['factura']);
    }

    public function test_rechaza_existencia_insuficiente_sin_guardar_nada(): void
    {
        Sanctum::actingAs($this->usuario);

        $this->postJson('/api/ventas', $this->datosVenta(['detalles' => [
            ['producto_id' => $this->martillo->id, 'cantidad' => '1'],
            ['producto_id' => $this->llave->id, 'cantidad' => '6'],
        ]]))->assertUnprocessable()->assertJsonValidationErrors('detalles.1.cantidad');

        $this->assertSame(0, Venta::withTrashed()->count());
        $this->assertSame('10.00', $this->existencia($this->martillo));
    }

    public function test_validaciones(): void
    {
        Sanctum::actingAs($this->usuario);

        $this->postJson('/api/ventas', ['metodo_pago_id' => $this->efectivo->id])
            ->assertUnprocessable()->assertJsonValidationErrors('detalles');
        $this->postJson('/api/ventas', $this->datosVenta(['metodo_pago_id' => 999]))
            ->assertUnprocessable()->assertJsonValidationErrors('metodo_pago_id');
        $this->postJson('/api/ventas', $this->datosVenta(['detalles' => [
            ['producto_id' => $this->martillo->id, 'cantidad' => '0'],
            ['producto_id' => $this->martillo->id, 'cantidad' => '1'],
        ]]))->assertUnprocessable()->assertJsonValidationErrors(['detalles.0.cantidad', 'detalles.0.producto_id']);
    }

    public function test_convierte_cotizacion_al_precio_cotizado(): void
    {
        $cotizacion = $this->cotizar();
        $cotizado = round(3 * (float) $this->martillo->precio_venta, 2);
        // El precio sube después de cotizar: la venta respeta el precio cotizado.
        $this->comoActor($this->usuario, fn () => $this->martillo->update(['precio_venta' => '999.00']));
        Sanctum::actingAs($this->usuario);

        $data = $this->postJson('/api/ventas', ['cotizacion_id' => $cotizacion->id, 'metodo_pago_id' => $this->tarjeta->id, 'referencia_pago' => 'VOU-123'])
            ->assertCreated()->json('data');

        $this->assertSame($cotizacion->codigo, $data['cotizacion']['codigo']);
        $this->assertSame($this->cliente->id, $data['cliente']['id']);
        $this->assertSame(number_format($cotizado, 2, '.', ''), $data['subtotal']); // precio cotizado, no el nuevo
        $this->assertSame(number_format($cotizado + round($cotizado * 0.15, 2), 2, '.', ''), $data['total']); // + ISV
        $this->assertSame('Vendida', $cotizacion->fresh()->estado->nombre);
        $this->assertSame('7.00', $this->existencia($this->martillo));

        // Una cotización se convierte una sola vez.
        $this->postJson('/api/ventas', ['cotizacion_id' => $cotizacion->id, 'metodo_pago_id' => $this->efectivo->id, 'monto_recibido' => '100000'])
            ->assertUnprocessable()->assertJsonValidationErrors('cotizacion_id');
    }

    public function test_no_convierte_rechazadas_ni_acepta_otro_cliente(): void
    {
        $cotizacion = $this->cotizar();
        Sanctum::actingAs($this->usuario);

        $this->postJson('/api/ventas', ['cotizacion_id' => $cotizacion->id, 'cliente_id' => $this->cliente->id, 'metodo_pago_id' => $this->efectivo->id, 'monto_recibido' => '100000'])
            ->assertUnprocessable()->assertJsonValidationErrors('cliente_id');

        $this->comoActor($this->usuario, fn () => $cotizacion->update(['estado_cotizacion_id' => $this->estado('Rechazada')->id]));
        Sanctum::actingAs($this->usuario);
        $this->postJson('/api/ventas', ['cotizacion_id' => $cotizacion->id, 'metodo_pago_id' => $this->efectivo->id, 'monto_recibido' => '100000'])
            ->assertUnprocessable()->assertJsonValidationErrors('cotizacion_id');
        $this->assertSame(0, Venta::count());
    }

    public function test_corrige_cobro_y_observacion_y_anular_devuelve_inventario(): void
    {
        $id = $this->vender()['id'];
        $cajero = $this->crearUsuario();
        Sanctum::actingAs($cajero);

        // Editar corrige el cobro y la observación; el total enviado se ignora.
        $this->putJson("/api/ventas/{$id}", ['metodo_pago_id' => $this->tarjeta->id, 'referencia_pago' => 'VOU-123', 'observacion' => 'Pagó con tarjeta', 'total' => '1'])
            ->assertOk()->assertJsonPath('data.metodo_pago.nombre', 'Tarjeta')
            ->assertJsonPath('data.referencia_pago', 'VOU-123')
            ->assertJsonPath('data.observacion', 'Pagó con tarjeta')
            ->assertJsonPath('data.total', '840.65')
            ->assertJsonPath('data.updated_by', $cajero->id);
        $this->putJson("/api/ventas/{$id}", ['metodo_pago_id' => $this->efectivo->id, 'monto_recibido' => '1'])
            ->assertUnprocessable()->assertJsonValidationErrors('monto_recibido');

        $this->postJson("/api/ventas/{$id}/anular")->assertUnprocessable()->assertJsonValidationErrors('motivo');
        $this->postJson("/api/ventas/{$id}/anular", ['motivo' => 'Cobro duplicado'])->assertOk()
            ->assertJsonPath('data.estado.nombre', 'Anulada')->assertJsonPath('data.anulacion.motivo', 'Cobro duplicado');
        $this->assertSame('10.00', $this->existencia($this->martillo));
        $this->assertSame('5.00', $this->existencia($this->llave));
        $this->assertSame(2, MovimientoInventario::where('venta_id', $id)
            ->whereHas('tipo', fn ($q) => $q->where('nombre', 'Devolución por anulación'))->count());

        $this->postJson("/api/ventas/{$id}/anular", ['motivo' => 'Cobro duplicado'])->assertUnprocessable()->assertJsonValidationErrors('venta');
    }

    public function test_solo_elimina_anuladas_y_restaura(): void
    {
        $id = $this->vender()['id'];

        $this->deleteJson("/api/ventas/{$id}")->assertUnprocessable()->assertJsonValidationErrors('venta');

        $this->postJson("/api/ventas/{$id}/anular", ['motivo' => 'Cobro duplicado']);
        $this->deleteJson("/api/ventas/{$id}")->assertNoContent();
        $this->getJson("/api/ventas/{$id}")->assertNotFound();
        $this->assertSame($this->usuario->id, Venta::withTrashed()->find($id)->deleted_by);
        $this->getJson('/api/ventas?ver=eliminados')->assertJsonPath('meta.total', 1);

        $this->postJson("/api/ventas/{$id}/restaurar")->assertOk()
            ->assertJsonPath('data.deleted_by', null)->assertJsonPath('data.estado.nombre', 'Anulada');
        $this->assertSame('10.00', $this->existencia($this->martillo)); // restaurar no mueve inventario
    }

    public function test_busca_filtra_y_pagina(): void
    {
        $this->crearCai($this->usuario, ['rango_final' => 100]);
        $uno = ['detalles' => [['producto_id' => $this->martillo->id, 'cantidad' => '1']]];
        $this->vender($uno);
        $this->vender($uno + ['cliente_id' => $this->cliente->id, 'metodo_pago_id' => $this->tarjeta->id]);
        $tercera = $this->vender($uno)['id'];
        $this->postJson("/api/ventas/{$tercera}/anular", ['motivo' => 'Cobro duplicado']);

        $this->getJson('/api/ventas?q=000-001-01-00000002')->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.cliente.nombre', 'María Rodríguez');
        $this->getJson('/api/ventas?q=maría')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/ventas?q=inexistente')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/ventas?metodo_pago_id='.$this->tarjeta->id)->assertJsonPath('meta.total', 1);
        $this->getJson('/api/ventas?estado_venta_id='.Venta::find($tercera)->estado_venta_id)->assertJsonPath('meta.total', 1);
        $this->getJson('/api/ventas?fecha_desde='.now()->toDateString())->assertJsonPath('meta.total', 3);
        $this->getJson('/api/ventas?fecha_hasta='.now()->subDay()->toDateString())->assertJsonPath('meta.total', 0);
        $this->getJson('/api/ventas?per_page=10')->assertJsonPath('meta.per_page', 10)->assertJsonPath('data.0.id', $tercera);
    }

    public function test_cobro_en_efectivo_con_cambio_y_con_tarjeta_con_referencia(): void
    {
        Sanctum::actingAs($this->usuario);
        // 2 martillos y 1.5 llaves: total L 840.65.
        $this->postJson('/api/ventas', $this->datosVenta(['monto_recibido' => null]))
            ->assertUnprocessable()->assertJsonValidationErrors(['monto_recibido' => 'con cuánto paga']);
        $this->postJson('/api/ventas', $this->datosVenta(['monto_recibido' => '800']))
            ->assertUnprocessable()->assertJsonValidationErrors(['monto_recibido' => 'no alcanza']);
        $this->assertSame(0, Venta::count());

        $efectivo = $this->vender(['monto_recibido' => '1000']);
        $this->assertSame('1000.00', $efectivo['monto_recibido']);
        $this->assertSame('159.35', $efectivo['cambio']);
        $this->assertNull($efectivo['referencia_pago']); // la referencia enviada se ignora en efectivo

        $this->postJson('/api/ventas', $this->datosVenta(['metodo_pago_id' => $this->tarjeta->id, 'referencia_pago' => '']))
            ->assertUnprocessable()->assertJsonValidationErrors(['referencia_pago' => 'voucher']);
        $tarjeta = $this->vender(['metodo_pago_id' => $this->tarjeta->id, 'referencia_pago' => ' vou-4512 ']);
        $this->assertSame('VOU-4512', $tarjeta['referencia_pago']);
        $this->assertNull($tarjeta['monto_recibido']);
        $this->assertNull($tarjeta['cambio']);
    }
}
