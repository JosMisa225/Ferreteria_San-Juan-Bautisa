<?php

namespace Tests\Feature\Inventario;

use App\Models\MovimientoInventario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Compras\ConDatosDeCompra;
use Tests\TestCase;

/**
 * Parte de: martillo 10 y llave 5 (dos «Ajuste positivo» de inventario inicial).
 */
class InventarioApiTest extends TestCase
{
    use ConDatosDeCompra;
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = $this->crearUsuario();
        $this->prepararCompras($this->usuario);
        Sanctum::actingAs($this->usuario);
    }

    private function ajustar(array $cambios = []): array
    {
        return $this->postJson('/api/inventario', array_merge([
            'producto_id' => $this->martillo->id, 'sentido' => 'salida', 'cantidad' => '2', 'observacion' => '  Dos martillos dañados  ',
        ], $cambios))->assertCreated()->json('data');
    }

    public function test_requiere_token(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/inventario')->assertUnauthorized();
        $this->postJson('/api/inventario', [])->assertUnauthorized();
    }

    public function test_registra_ajustes_y_audita(): void
    {
        $data = $this->ajustar(['created_by' => 999, 'empleado_id' => 999, 'fecha' => '2020-01-01']);

        $this->assertSame('Ajuste negativo', $data['tipo']['nombre']);
        $this->assertSame('-2.00', $data['cantidad_con_signo']);
        $this->assertSame('Dos martillos dañados', $data['observacion']);
        $this->assertSame('Ajuste manual', $data['origen']['texto']);
        $this->assertTrue($data['ajuste_manual']);
        $this->assertSame($this->usuario->id, $data['created_by']);
        $this->assertSame($this->usuario->empleado_id, $data['empleado']['id']);
        $this->assertStringStartsWith(now()->toDateString(), $data['fecha']);
        $this->assertSame('8.00', $this->existencia($this->martillo));

        $this->ajustar(['sentido' => 'entrada', 'cantidad' => '0.5', 'observacion' => 'Conteo físico']);
        $this->assertSame('8.50', $this->existencia($this->martillo));
    }

    public function test_validaciones_y_existencia_insuficiente(): void
    {
        $this->postJson('/api/inventario', ['producto_id' => 999, 'sentido' => 'otro', 'cantidad' => '0', 'observacion' => 'x'])
            ->assertUnprocessable()->assertJsonValidationErrors(['producto_id', 'sentido', 'cantidad', 'observacion']);

        $this->postJson('/api/inventario', [
            'producto_id' => $this->llave->id, 'sentido' => 'salida', 'cantidad' => '6', 'observacion' => 'Merma grande',
        ])->assertUnprocessable()->assertJsonValidationErrors('cantidad');
        $this->assertSame('5.00', $this->existencia($this->llave));
    }

    public function test_editar_solo_cambia_el_motivo(): void
    {
        $id = $this->ajustar()['id'];
        $editor = $this->crearUsuario();
        Sanctum::actingAs($editor);

        $this->putJson("/api/inventario/{$id}", ['observacion' => 'Dañados en bodega', 'cantidad' => '9', 'sentido' => 'entrada'])
            ->assertOk()->assertJsonPath('data.observacion', 'Dañados en bodega')
            ->assertJsonPath('data.cantidad', '2.00')->assertJsonPath('data.updated_by', $editor->id);
        $this->assertSame('8.00', $this->existencia($this->martillo));
    }

    public function test_eliminar_deshace_y_restaurar_reaplica(): void
    {
        $positivo = $this->ajustar(['sentido' => 'entrada', 'cantidad' => '3', 'observacion' => 'Sobrante en conteo'])['id'];
        $this->assertSame('13.00', $this->existencia($this->martillo));

        $this->deleteJson("/api/inventario/{$positivo}")->assertNoContent();
        $this->assertSame('10.00', $this->existencia($this->martillo));
        $this->assertSame($this->usuario->id, MovimientoInventario::withTrashed()->find($positivo)->deleted_by);
        $this->getJson('/api/inventario?ver=eliminados')->assertJsonPath('meta.total', 1);

        $this->postJson("/api/inventario/{$positivo}/restaurar")->assertOk()->assertJsonPath('data.deleted_by', null);
        $this->assertSame('13.00', $this->existencia($this->martillo));

        // Quitar el ajuste positivo de la llave dejaría existencia negativa tras vender.
        $inicialLlave = MovimientoInventario::where('producto_id', $this->llave->id)->value('id');
        $this->postJson('/api/ventas', $this->datosVenta(['detalles' => [['producto_id' => $this->llave->id, 'cantidad' => '2']]]))->assertCreated();
        $this->deleteJson("/api/inventario/{$inicialLlave}")->assertUnprocessable()->assertJsonValidationErrors('movimiento');
        $this->assertSame('3.00', $this->existencia($this->llave));
    }

    public function test_movimientos_de_compras_y_ventas_no_se_tocan(): void
    {
        $compra = $this->postJson('/api/compras', $this->datosCompra())->assertCreated()->json('data.id');
        $movimiento = MovimientoInventario::where('compra_id', $compra)->value('id');

        $this->putJson("/api/inventario/{$movimiento}", ['observacion' => 'Cambio indebido'])
            ->assertUnprocessable()->assertJsonValidationErrors('movimiento');
        $this->deleteJson("/api/inventario/{$movimiento}")
            ->assertUnprocessable()->assertJsonPath('errors.movimiento.0', "Este movimiento pertenece a Compra #{$compra}: solo cambia desde ese módulo.");
        $this->getJson("/api/inventario/{$movimiento}")->assertOk()->assertJsonPath('data.ajuste_manual', false);
    }

    public function test_kardex_con_saldo_filtros_y_busqueda(): void
    {
        $this->travel(1)->minutes();
        $this->postJson('/api/compras', $this->datosCompra(['fecha' => now()->format('Y-m-d H:i')]))->assertCreated(); // martillo +20, llave +4.5
        $this->travel(1)->minutes();
        $this->ajustar(['cantidad' => '5', 'observacion' => 'Merma por óxido']); // martillo −5

        // Más reciente primero; saldo = existencia tras cada movimiento.
        $kardex = $this->getJson("/api/inventario?producto_id={$this->martillo->id}")->assertJsonPath('meta.total', 3)->json('data');
        $this->assertSame(['25.00', '30.00', '10.00'], array_column($kardex, 'saldo'));
        $this->assertSame(['-5.00', '20.00', '10.00'], array_column($kardex, 'cantidad_con_signo'));

        $this->getJson('/api/inventario')->assertJsonMissingPath('data.0.saldo');
        $this->getJson('/api/inventario?origen=compra')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/inventario?origen=ajuste')->assertJsonPath('meta.total', 3);
        $this->getJson('/api/inventario?q=óxido')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/inventario?q=llave')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/inventario?per_page=10&origen=nada')->assertUnprocessable()->assertJsonValidationErrors('origen');
    }
}
