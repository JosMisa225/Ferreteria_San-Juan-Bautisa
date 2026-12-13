<?php

namespace Tests\Feature\Pedidos;

use App\Models\Cargo;
use App\Models\DetallePedido;
use App\Models\EstadoPedido;
use App\Models\MovimientoInventario;
use App\Models\Pedido;
use App\Models\Ruta;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PedidoApiTest extends TestCase
{
    use ConPedidos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararPedidos();
    }

    private function crear(array $datos): int
    {
        return $this->postJson('/api/pedidos', $datos)->assertCreated()->json('data.id');
    }

    private function accion(int $id, string $accion): TestResponse
    {
        return $this->postJson("/api/pedidos/$id/$accion");
    }

    /** Prepara el pedido y lo deja en una ruta que ya salió. */
    private function despachar(int $id): int
    {
        $ruta = $this->crearRuta()->id;
        Sanctum::actingAs($this->usuario);
        $this->accion($id, 'preparar')->assertOk();
        $this->putJson("/api/pedidos/$id/ruta", ['ruta_id' => $ruta])->assertOk();
        $this->postJson("/api/rutas/$ruta/iniciar")->assertOk();

        return $ruta;
    }

    public function test_sin_token_responde_401(): void
    {
        $this->getJson('/api/pedidos')->assertStatus(401);
        $this->getJson('/api/pedidos/catalogos')->assertStatus(401);
        $this->postJson('/api/pedidos', $this->datos())->assertStatus(401);
        $this->accion(1, 'entregar')->assertStatus(401);
        $this->putJson('/api/pedidos/1/ruta', ['ruta_id' => null])->assertStatus(401);
        $this->assertSame(0, Pedido::count());
    }

    public function test_crea_con_precios_del_servidor_y_auditoria_sin_mover_inventario(): void
    {
        Sanctum::actingAs($this->usuario);
        $datos = $this->datos(['codigo' => 'X', 'estado_pedido_id' => 4, 'empleado_id' => 999, 'ruta_id' => 9, 'created_by' => 999]);
        $datos['detalles'][0]['precio_unitario'] = '1.00';

        $this->postJson('/api/pedidos', $datos)->assertCreated()
            ->assertJsonPath('data.codigo', 'PED-000001')
            ->assertJsonPath('data.estado.nombre', 'Recibido')
            ->assertJsonPath('data.empleado.id', $this->usuario->empleado_id)
            ->assertJsonPath('data.ruta', null)
            ->assertJsonPath('data.venta_id', null)
            ->assertJsonPath('data.detalles.0.precio_unitario', '185.50')
            ->assertJsonPath('data.subtotal', '731.00')
            ->assertJsonPath('data.impuesto', '109.65')
            ->assertJsonPath('data.total_a_cobrar', '920.65')
            ->assertJsonPath('data.created_by', $this->usuario->id);

        $this->assertSame(2, DetallePedido::where('created_by', $this->usuario->id)->count());
        $this->assertSame('10.00', $this->existencia($this->martillo));
        $this->postJson('/api/pedidos', $this->datos())->assertJsonPath('data.codigo', 'PED-000002');
    }

    public function test_valida_los_datos(): void
    {
        Sanctum::actingAs($this->usuario);
        $linea = ['producto_id' => $this->martillo->id, 'cantidad' => '1'];

        $casos = [
            'cliente_id' => ['cliente_id' => null],
            'metodo_pago_id' => ['metodo_pago_id' => null],
            'direccion_cliente_id' => ['direccion_cliente_id' => null],
            'costo_envio' => ['costo_envio' => '-1'],
            'fecha_entrega_estimada' => ['fecha_entrega_estimada' => today()->subDay()->format('Y-m-d\TH:i')],
            'detalles' => ['detalles' => []],
            'detalles.0.cantidad' => ['detalles' => [['cantidad' => '0'] + $linea]],
            'detalles.1.producto_id' => ['detalles' => [$linea, $linea]],
        ];
        foreach ($casos as $campo => $cambios) {
            $this->postJson('/api/pedidos', $this->datos($cambios))->assertStatus(422)->assertJsonValidationErrors($campo);
        }
        foreach ([null, now()->subHour()->format('Y-m-d\TH:i')] as $fecha) {
            $this->postJson('/api/pedidos', $this->datos(['fecha_entrega_estimada' => $fecha]))->assertJsonValidationErrors('fecha_entrega_estimada');
        }
        // La dirección debe ser del cliente del pedido.
        $this->postJson('/api/pedidos', $this->datos(['direccion_cliente_id' => $this->otraCasa->id]))
            ->assertStatus(422)->assertJsonValidationErrors('direccion_cliente_id');
        $this->assertSame(0, Pedido::count());
    }

    public function test_retiro_en_tienda_no_lleva_direccion_envio_ni_ruta_y_genera_la_venta(): void
    {
        $this->crearCai($this->usuario);
        $ruta = $this->crearRuta();
        Sanctum::actingAs($this->usuario);
        $id = $this->postJson('/api/pedidos', $this->datosRetiro())->assertCreated()
            ->assertJsonPath('data.direccion', null)->assertJsonPath('data.costo_envio', '0.00')->json('data.id');
        $this->putJson("/api/pedidos/$id/ruta", ['ruta_id' => $ruta->id])->assertJsonValidationErrors('ruta_id');

        $this->accion($id, 'entregar')->assertStatus(422); // falta prepararlo
        $this->accion($id, 'preparar')->assertOk()->assertJsonPath('data.estado.nombre', 'Preparando');
        $this->assertSame('8.00', $this->existencia($this->martillo));
        $this->assertSame('3.50', $this->existencia($this->llave));
        $this->accion($id, 'preparar')->assertStatus(422);

        $ventaId = $this->accion($id, 'entregar')->assertOk()->assertJsonPath('data.estado.nombre', 'Entregado')->json('data.venta_id');
        $venta = Venta::with('factura', 'detalles')->findOrFail($ventaId);
        $this->assertSame(['731.00', '109.65', '840.65'], [$venta->subtotal, $venta->impuesto, $venta->total]);
        $this->assertSame($this->cliente->id, $venta->cliente_id);
        $this->assertCount(2, $venta->detalles);
        $this->assertNotNull($venta->factura);
        $this->assertNotNull(Pedido::find($id)->fecha_entrega);

        // El inventario salió una sola vez y el entregado ya no cambia.
        $this->assertSame('8.00', $this->existencia($this->martillo));
        $this->assertSame(2, MovimientoInventario::where('pedido_id', $id)->count());
        $this->assertSame(0, MovimientoInventario::where('venta_id', $ventaId)->count());
        $this->accion($id, 'entregar')->assertStatus(422);
        $this->accion($id, 'cancelar')->assertStatus(422);
        $this->deleteJson("/api/pedidos/$id")->assertStatus(422);
        $this->assertSame(1, Venta::count());
    }

    public function test_a_domicilio_se_entrega_con_la_ruta_en_curso(): void
    {
        $ruta = $this->crearRuta()->id;
        Sanctum::actingAs($this->usuario);
        $id = $this->crear($this->datos());
        $this->postJson("/api/rutas/$ruta/iniciar")->assertStatus(422)->assertJsonValidationErrors('ruta'); // sin pedidos
        $this->putJson("/api/pedidos/$id/ruta", ['ruta_id' => $ruta])->assertOk()->assertJsonPath('data.ruta.codigo', 'RUT-000001');

        $this->postJson("/api/rutas/$ruta/iniciar")->assertStatus(422)->assertJsonValidationErrors('ruta'); // sin preparar
        $this->accion($id, 'preparar')->assertOk();
        Sanctum::actingAs($this->repartidor());
        $this->accion($id, 'entregar')->assertStatus(422); // la ruta no ha salido
        Sanctum::actingAs($this->usuario);
        $this->postJson("/api/rutas/$ruta/iniciar")->assertOk();
        $this->assertTrue(Pedido::with('estado')->find($id)->tieneEstado('En ruta'));

        $this->accion($id, 'cancelar')->assertStatus(422);
        $this->putJson("/api/pedidos/$id/ruta", ['ruta_id' => null])->assertStatus(422);
        $this->postJson("/api/rutas/$ruta/finalizar")->assertStatus(422)->assertJsonValidationErrors('ruta'); // falta marcarlo
        $this->accion($id, 'entregar')->assertForbidden(); // el administrador no marca entregas
        Sanctum::actingAs($this->repartidor());
        $this->accion($id, 'entregar')->assertOk()->assertJsonPath('data.ruta.id', $ruta)
            ->assertJsonPath('data.entregas.0.resultado', 'Entregado');
        $this->accion($id, 'entregar')->assertStatus(422); // ya se marcó
        Sanctum::actingAs($this->usuario);

        // Con todo marcado la ruta viene de regreso; bodega la finaliza al llegar.
        $this->getJson("/api/rutas/$ruta")->assertJsonPath('data.estado.nombre', 'De regreso')
            ->assertJsonPath('data.entregas.0.resultado', 'Entregado');
        $this->postJson("/api/rutas/$ruta/finalizar")->assertOk()->assertJsonPath('data.estado.nombre', 'Finalizada');
    }

    public function test_no_recibido_queda_sin_cobrar_vuelve_a_salir_en_otra_ruta_o_se_cancela(): void
    {
        Sanctum::actingAs($this->usuario);
        $id = $this->crear($this->datos());
        $primera = $this->despachar($id);
        $this->postJson("/api/pedidos/$id/no-recibido")->assertForbidden(); // el administrador no lo marca
        Sanctum::actingAs($this->repartidor());

        $this->postJson("/api/pedidos/$id/no-recibido", ['observacion' => str_repeat('x', 256)])->assertJsonValidationErrors('observacion');
        $this->postJson("/api/pedidos/$id/no-recibido", ['observacion' => '  Nadie en   casa '])->assertOk()
            ->assertJsonPath('data.estado.nombre', 'No recibido')
            ->assertJsonPath('data.venta_id', null)
            ->assertJsonPath('data.entregas.0.resultado', 'No recibido')
            ->assertJsonPath('data.entregas.0.observacion', 'Nadie en casa');
        $this->accion($id, 'entregar')->assertStatus(422);
        Sanctum::actingAs($this->usuario);
        $this->getJson("/api/rutas/$primera")->assertJsonPath('data.estado.nombre', 'De regreso');
        $this->postJson("/api/rutas/$primera/finalizar")->assertOk();
        $this->putJson("/api/pedidos/$id/ruta", ['ruta_id' => $primera])->assertJsonValidationErrors('ruta_id'); // ya finalizó

        // Otra ruta: sale sin volver a prepararlo (los productos siguen apartados).
        $segunda = $this->crearRuta('HAA2222')->id;
        Sanctum::actingAs($this->usuario);
        $this->putJson("/api/pedidos/$id/ruta", ['ruta_id' => $segunda])->assertOk()->assertJsonPath('data.ruta.id', $segunda);
        $this->postJson("/api/rutas/$segunda/iniciar")->assertOk();
        $this->assertTrue(Pedido::with('estado')->find($id)->tieneEstado('En ruta'));
        $this->accion($id, 'cancelar')->assertStatus(422); // va en camino
        Sanctum::actingAs($this->repartidor());
        $this->postJson("/api/pedidos/$id/no-recibido")->assertOk();
        Sanctum::actingAs($this->usuario);
        $this->assertSame(2, Pedido::find($id)->entregas()->count()); // historial de viajes

        $this->accion($id, 'cancelar')->assertOk()->assertJsonPath('data.estado.nombre', 'Cancelado');
        $this->assertSame('10.00', $this->existencia($this->martillo));
        $this->assertSame('5.00', $this->existencia($this->llave));
        $this->assertSame(4, MovimientoInventario::where('pedido_id', $id)->count());
        $this->assertSame(0, Venta::count());
    }

    public function test_preparar_sin_existencia_no_cambia_nada(): void
    {
        Sanctum::actingAs($this->usuario);
        $id = $this->crear($this->datos(['detalles' => [
            ['producto_id' => $this->martillo->id, 'cantidad' => '2'],
            ['producto_id' => $this->llave->id, 'cantidad' => '6'],
        ]]));

        $this->accion($id, 'preparar')->assertStatus(422)->assertJsonValidationErrors('pedido');
        $this->assertSame('10.00', $this->existencia($this->martillo));
        $this->assertTrue(Pedido::with('estado')->find($id)->tieneEstado('Recibido'));
    }

    public function test_cancelar_o_eliminar_la_ruta_libera_sus_pedidos(): void
    {
        $rutas = [$this->crearRuta('HAA1111')->id];
        Sanctum::actingAs($this->usuario);
        $id = $this->crear($this->datos());

        $this->putJson("/api/pedidos/$id/ruta", ['ruta_id' => $rutas[0]])->assertOk();
        $this->postJson("/api/rutas/{$rutas[0]}/cancelar")->assertOk();
        $this->assertNull(Pedido::find($id)->ruta);

        $rutas[] = $this->crearRuta('HAA2222')->id;
        Sanctum::actingAs($this->usuario);
        $this->putJson("/api/pedidos/$id/ruta", ['ruta_id' => $rutas[1]])->assertOk();
        $this->deleteJson("/api/rutas/{$rutas[1]}")->assertNoContent();
        $this->assertNull(Pedido::find($id)->ruta);
        $this->assertSame(0, Pedido::find($id)->entregas()->count()); // los viajes quedan en la papelera, con su auditoría
        $this->putJson("/api/pedidos/$id/ruta", [])->assertJsonValidationErrors('ruta_id');
    }

    public function test_entrega_de_una_venta_por_partes_sin_mover_inventario(): void
    {
        $venta = $this->vender(); // 2 martillos y 1.5 llaves
        Sanctum::actingAs($this->usuario);
        $datos = fn ($cantidad) => collect($this->datos([
            'venta_id' => $venta->id,
            'cliente_id' => $this->otroCliente->id, // se ignora: el cliente es el de la venta
            'detalles' => [['producto_id' => $this->martillo->id, 'cantidad' => $cantidad]],
        ]))->except(['metodo_pago_id'])->all();

        $this->postJson('/api/pedidos', $datos('3'))->assertJsonValidationErrors('detalles.0.cantidad');
        $primero = $this->postJson('/api/pedidos', $datos('1'))->assertCreated()
            ->assertJsonPath('data.cliente.id', $this->cliente->id)
            ->assertJsonPath('data.desde_venta', true)
            ->assertJsonPath('data.metodo_pago', null)
            ->assertJsonPath('data.total_a_cobrar', '80.00')
            ->json('data.id');
        $this->postJson('/api/pedidos', $datos('2'))->assertJsonValidationErrors('detalles.0.cantidad');
        $this->putJson("/api/pedidos/$primero", $datos('2'))->assertOk(); // al editar no se cuenta a sí mismo
        $this->putJson("/api/pedidos/$primero", $datos('1'))->assertOk();
        $segundo = $this->crear($datos('1'));

        // Con pedidos pendientes la venta no se anula.
        $this->postJson("/api/ventas/{$venta->id}/anular", ['motivo' => 'Prueba de anulación'])->assertJsonValidationErrors('venta');

        $this->despachar($primero);
        Sanctum::actingAs($this->repartidor());
        $this->accion($primero, 'entregar')->assertOk()->assertJsonPath('data.venta_id', $venta->id);
        $this->assertSame(1, Venta::count());
        $this->assertSame('8.00', $this->existencia($this->martillo)); // solo lo de la venta
        $this->assertSame(0, MovimientoInventario::whereNotNull('pedido_id')->count());
        Sanctum::actingAs($this->usuario);

        // Si se elimina el segundo y otro toma su lugar, ya no se puede restaurar.
        $this->deleteJson("/api/pedidos/$segundo")->assertNoContent();
        $tercero = $this->crear($datos('1'));
        $this->accion($segundo, 'restaurar')->assertJsonValidationErrors('pedido');
        $this->accion($tercero, 'cancelar')->assertOk();
        $this->accion($segundo, 'restaurar')->assertOk();
        $this->accion($segundo, 'cancelar')->assertOk();
        $this->postJson("/api/ventas/{$venta->id}/anular", ['motivo' => 'Prueba de anulación'])->assertOk();
        $this->postJson('/api/pedidos', $datos('1'))->assertJsonValidationErrors('venta_id');
    }

    public function test_venta_a_consumidor_final_exige_quien_recibe_y_solo_lleva_sus_productos(): void
    {
        $venta = $this->vender(['cliente_id' => null, 'detalles' => [['producto_id' => $this->martillo->id, 'cantidad' => '1']]]);
        Sanctum::actingAs($this->usuario);
        $datos = $this->datos(['venta_id' => $venta->id, 'detalles' => [['producto_id' => $this->martillo->id, 'cantidad' => '1']]]);

        $this->postJson('/api/pedidos', ['cliente_id' => null] + $datos)->assertJsonValidationErrors('cliente_id');
        $this->postJson('/api/pedidos', ['detalles' => [['producto_id' => $this->llave->id, 'cantidad' => '1']]] + $datos)
            ->assertJsonValidationErrors('detalles.0.producto_id');
        $this->postJson('/api/pedidos', $datos)->assertCreated()->assertJsonPath('data.cliente.id', $this->cliente->id);
    }

    public function test_editar_reemplaza_las_lineas_y_respeta_el_precio_pactado(): void
    {
        Sanctum::actingAs($this->usuario);
        $id = $this->crear($this->datos(['detalles' => [['producto_id' => $this->martillo->id, 'cantidad' => '2']]]));
        $this->martillo->update(['precio_venta' => '200.00']);
        $this->llave->update(['precio_venta' => '250.00']);

        $this->putJson("/api/pedidos/$id", $this->datos(['observacion' => 'Llamar antes']))->assertOk()
            ->assertJsonCount(2, 'data.detalles')
            ->assertJsonPath('data.detalles.0.precio_unitario', '185.50')
            ->assertJsonPath('data.detalles.1.precio_unitario', '250.00')
            ->assertJsonPath('data.updated_by', $this->usuario->id);
        $this->assertSame(1, DetallePedido::onlyTrashed()->where('deleted_by', $this->usuario->id)->count());

        // Al pasar a retiro en tienda se queda sin ruta.
        $ruta = $this->crearRuta()->id;
        Sanctum::actingAs($this->usuario);
        $this->putJson("/api/pedidos/$id/ruta", ['ruta_id' => $ruta])->assertOk();
        $this->putJson("/api/pedidos/$id", $this->datosRetiro())->assertOk()->assertJsonPath('data.ruta', null)->assertJsonPath('data.direccion', null);

        $this->accion($id, 'preparar')->assertOk();
        $this->putJson("/api/pedidos/$id", $this->datos())->assertJsonValidationErrors('pedido');
    }

    public function test_papelera_y_bloqueo_de_cliente_y_direccion(): void
    {
        Sanctum::actingAs($this->usuario);
        $id = $this->crear($this->datos());
        $this->deleteJson("/api/clientes/{$this->cliente->id}")->assertJsonValidationErrors('cliente');
        $this->deleteJson("/api/direcciones/{$this->casa->id}")->assertJsonValidationErrors('direccion');

        $this->deleteJson("/api/pedidos/$id")->assertNoContent();
        $this->assertSame($this->usuario->id, Pedido::withTrashed()->find($id)->deleted_by);
        $this->getJson("/api/pedidos/$id")->assertNotFound();
        $this->getJson('/api/pedidos?ver=eliminados')->assertJsonPath('meta.total', 1);

        $this->deleteJson("/api/direcciones/{$this->casa->id}")->assertNoContent();
        $this->accion($id, 'restaurar')->assertJsonValidationErrors('pedido'); // su dirección está en la papelera
        $this->postJson("/api/direcciones/{$this->casa->id}/restaurar")->assertOk();
        $this->accion($id, 'restaurar')->assertOk()->assertJsonPath('data.deleted_at', null);
    }

    public function test_busca_filtra_y_pagina(): void
    {
        Sanctum::actingAs($this->usuario);
        $this->crear($this->datos());
        $this->crear($this->datos(['cliente_id' => $this->otroCliente->id, 'direccion_cliente_id' => $this->otraCasa->id]));
        $retiro = $this->crear($this->datosRetiro());
        $this->accion($retiro, 'preparar')->assertOk();

        $casos = [
            'q=PED-000002' => 1, 'q=mejía' => 1, 'q=mangos' => 1, 'q=rodríguez+centro' => 1, 'q=0601199500101' => 2, 'q=nadie' => 0,
            'estado_pedido_id='.$this->idDe(EstadoPedido::class, 'Preparando') => 1,
            'origen=encargo' => 3, 'origen=venta' => 0,
            'fecha_desde='.today()->addDay()->toDateString() => 0,
            'fecha_hasta='.today()->toDateString() => 3,
        ];
        foreach ($casos as $consulta => $total) {
            $this->getJson("/api/pedidos?$consulta")->assertOk()->assertJsonPath('meta.total', $total);
        }
        $this->getJson('/api/pedidos?per_page=10&page=2')->assertOk()->assertJsonPath('meta.per_page', 10)->assertJsonCount(0, 'data');
        $this->getJson('/api/pedidos?per_page=7')->assertStatus(422);
        $this->getJson('/api/pedidos/catalogos')->assertOk()->assertJsonCount(6, 'data.estados')->assertJsonMissingPath('data.canales');
    }

    public function test_un_pedido_atrasado_se_edita_sin_cambiar_su_fecha(): void
    {
        Sanctum::actingAs($this->usuario);
        $datos = $this->datos();
        $id = $this->crear($datos);
        $this->travel(3)->days();

        $this->putJson("/api/pedidos/$id", ['observacion' => 'Llamar antes'] + $datos)->assertOk();
        $this->putJson("/api/pedidos/$id", ['fecha_entrega_estimada' => now()->subDay()->format('Y-m-d\TH:i')] + $datos)
            ->assertJsonValidationErrors('fecha_entrega_estimada');
    }

    public function test_volver_a_recibido_regresa_los_productos(): void
    {
        Sanctum::actingAs($this->usuario);
        $id = $this->crear($this->datos());
        $this->accion($id, 'regresar')->assertJsonValidationErrors('pedido'); // todavía no se preparó

        $this->accion($id, 'preparar')->assertOk();
        $this->assertSame('8.00', $this->existencia($this->martillo));
        $this->accion($id, 'regresar')->assertOk()->assertJsonPath('data.estado.nombre', 'Recibido');
        $this->assertSame('10.00', $this->existencia($this->martillo));
        $this->assertSame(1, MovimientoInventario::where('pedido_id', $id)
            ->whereHas('tipo', fn ($t) => $t->where('nombre', 'Devolución por pedido no preparado'))->where('producto_id', $this->martillo->id)->count());

        // Ya se puede editar otra vez.
        $this->putJson("/api/pedidos/$id", $this->datos(['observacion' => 'Corregido']))->assertOk();
    }

    public function test_la_entrega_de_una_venta_es_solo_a_domicilio(): void
    {
        $venta = $this->vender();
        Sanctum::actingAs($this->usuario);
        $this->postJson('/api/pedidos', $this->datosRetiro(['venta_id' => $venta->id]))
            ->assertUnprocessable()->assertJsonValidationErrors(['tipo_entrega_id' => 'no hace falta pedido']);
    }

    public function test_crea_una_ruta_nueva_desde_el_pedido_sin_personal(): void
    {
        $vehiculo = $this->crearRuta()->vehiculo_id; // ruta de hoy con ese vehículo
        Sanctum::actingAs($this->usuario);
        $id = $this->crear($this->datos());
        $manana = today()->addDay()->toDateString();

        // Sin un conductor y un repartidor libres ese día no hay viaje.
        $this->postJson("/api/pedidos/$id/ruta-nueva", ['vehiculo_id' => $vehiculo, 'fecha' => $manana])
            ->assertUnprocessable()->assertJsonValidationErrors(['fecha' => 'No hay conductores disponibles']);
        $this->comoActor($this->usuario, function () {
            $this->usuario->empleado->update(['cargo_id' => Cargo::firstOrCreate(['nombre' => 'Conductor'])->id]);
        });
        Sanctum::actingAs($this->usuario);
        $this->postJson("/api/pedidos/$id/ruta-nueva", ['vehiculo_id' => $vehiculo, 'fecha' => $manana])
            ->assertUnprocessable()->assertJsonValidationErrors(['fecha' => 'No hay repartidores disponibles']);
        $this->comoActor($this->usuario, function () {
            $this->repartidor()->empleado->update(['cargo_id' => Cargo::firstOrCreate(['nombre' => 'Repartidor'])->id]);
        });
        Sanctum::actingAs($this->usuario);

        // El vehículo ya va en una ruta hoy (y el personal también): se rechaza.
        $this->postJson("/api/pedidos/$id/ruta-nueva", ['vehiculo_id' => $vehiculo, 'fecha' => today()->toDateString()])
            ->assertUnprocessable()->assertJsonValidationErrors(['fecha' => 'No hay conductores disponibles']);
        $this->postJson("/api/pedidos/$id/ruta-nueva", ['vehiculo_id' => $vehiculo, 'fecha' => today()->subDay()->toDateString()])
            ->assertUnprocessable()->assertJsonValidationErrors('fecha');

        $codigo = $this->postJson("/api/pedidos/$id/ruta-nueva", ['vehiculo_id' => $vehiculo, 'fecha' => $manana])
            ->assertOk()->json('data.ruta.codigo');
        $ruta = Ruta::where('codigo', $codigo)->firstOrFail();
        $this->assertSame(0, $ruta->personal()->count());
        $this->assertSame('Programada', $ruta->estado->nombre);
    }
}
