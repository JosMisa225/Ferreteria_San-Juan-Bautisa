<?php

namespace Tests\Feature\Compras;

use App\Models\Categoria;
use App\Models\Compra;
use App\Models\MovimientoInventario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompraApiTest extends TestCase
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

    private function comprar(array $cambios = []): array
    {
        return $this->postJson('/api/compras', $this->datosCompra($cambios))->assertCreated()->json('data');
    }

    public function test_requiere_token(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/compras')->assertUnauthorized();
        $this->postJson('/api/compras', [])->assertUnauthorized();
    }

    public function test_registra_suma_existencia_y_audita(): void
    {
        $data = $this->comprar(['created_by' => 999, 'empleado_id' => 999, 'total' => '1.00']);

        $this->assertSame('000-001-01-00000001', $data['numero_factura_proveedor']);
        $this->assertSame('Distribuidora Truper', $data['proveedor']['razon_social']);
        $this->assertSame($this->usuario->empleado_id, $data['empleado']['id']);
        $this->assertSame($this->usuario->id, $data['created_by']);
        $this->assertSame('3085.00', $data['total']); // 20 × 120.50 + 4.5 × 150
        $this->assertSame('2410.00', $data['detalles'][0]['subtotal']);

        $this->assertSame('30.00', $this->existencia($this->martillo));
        $this->assertSame('9.50', $this->existencia($this->llave));
        $movimiento = MovimientoInventario::where('compra_id', $data['id'])->where('producto_id', $this->martillo->id)->firstOrFail();
        $this->assertSame('Entrada por compra', $movimiento->tipo->nombre);
        $this->assertSame(now()->subDay()->format('Y-m-d H:i'), $movimiento->fecha->format('Y-m-d H:i')); // fecha de la compra
    }

    public function test_validaciones(): void
    {
        $this->comprar();

        $this->postJson('/api/compras', $this->datosCompra([
            'numero_factura_proveedor' => ' 000-001-01-00000001 ', // repetida para el mismo proveedor
            'fecha' => now()->addDay()->toDateString(),
            'detalles' => [
                ['producto_id' => $this->martillo->id, 'cantidad' => '0', 'costo_unitario' => '-1'],
                ['producto_id' => $this->martillo->id, 'cantidad' => '1.234', 'costo_unitario' => '5'],
            ],
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'numero_factura_proveedor', 'fecha', 'detalles.0.cantidad', 'detalles.0.costo_unitario',
            'detalles.1.producto_id', 'detalles.1.cantidad',
        ]);

        // El número de factura sigue el formato de la SAR; 16 dígitos seguidos se aceptan con sus guiones.
        foreach (['HOLA', '001-001-01-123', '1234567890'] as $factura) {
            $this->postJson('/api/compras', $this->datosCompra(['numero_factura_proveedor' => $factura]))
                ->assertUnprocessable()->assertJsonValidationErrors(['numero_factura_proveedor' => 'formato de la SAR']);
        }
        $this->postJson('/api/compras', $this->datosCompra(['numero_factura_proveedor' => '0010010100004512']))
            ->assertCreated()->assertJsonPath('data.numero_factura_proveedor', '001-001-01-00004512');

        $this->postJson('/api/compras', $this->datosCompra(['proveedor_id' => 999, 'detalles' => []]))
            ->assertUnprocessable()->assertJsonValidationErrors(['proveedor_id', 'detalles']);

        // El mismo número de factura sí vale para otro proveedor.
        $this->comprar(['proveedor_id' => $this->provAceros->id]);
    }

    public function test_editar_solo_cambia_el_encabezado(): void
    {
        $id = $this->comprar()['id'];
        $editor = $this->crearUsuario();
        Sanctum::actingAs($editor);

        $data = $this->putJson("/api/compras/{$id}", [
            'numero_factura_proveedor' => '000-001-01-00000099',
            'fecha' => now()->subDays(2)->format('Y-m-d H:i'),
            'proveedor_id' => $this->provAceros->id,
            'detalles' => [['producto_id' => $this->martillo->id, 'cantidad' => '99', 'costo_unitario' => '1']],
        ])->assertOk()->json('data');

        $this->assertSame('000-001-01-00000099', $data['numero_factura_proveedor']);
        $this->assertNull($data['observacion']);
        $this->assertSame('Distribuidora Truper', $data['proveedor']['razon_social']);
        $this->assertCount(2, $data['detalles']);
        $this->assertSame($editor->id, $data['updated_by']);
        $this->assertSame('30.00', $this->existencia($this->martillo));

        $otra = $this->comprar(['numero_factura_proveedor' => '000-001-01-00000002'])['id'];
        $this->putJson("/api/compras/{$otra}", ['numero_factura_proveedor' => '0000010100000099', 'fecha' => now()->toDateString()])
            ->assertUnprocessable()->assertJsonValidationErrors('numero_factura_proveedor');
    }

    public function test_eliminar_revierte_existencia_y_restaurar_la_suma(): void
    {
        $id = $this->comprar()['id'];

        $this->deleteJson("/api/compras/{$id}")->assertNoContent();
        $this->assertSame('10.00', $this->existencia($this->martillo));
        $this->assertSame('5.00', $this->existencia($this->llave));
        $this->assertSame($this->usuario->id, Compra::withTrashed()->find($id)->deleted_by);
        $this->getJson("/api/compras/{$id}")->assertNotFound();
        $this->getJson('/api/compras?ver=eliminados')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.total', '3085.00');
        $this->assertSame(2, MovimientoInventario::where('compra_id', $id)
            ->whereHas('tipo', fn ($t) => $t->where('nombre', 'Ajuste negativo'))->count());

        $this->postJson("/api/compras/{$id}/restaurar")->assertOk()->assertJsonPath('data.deleted_by', null);
        $this->assertSame('30.00', $this->existencia($this->martillo));
        $this->assertSame(6, MovimientoInventario::where('compra_id', $id)->count());
    }

    public function test_no_elimina_si_la_mercaderia_ya_se_vendio(): void
    {
        $id = $this->comprar()['id'];
        $this->postJson('/api/ventas', $this->datosVenta([
            'detalles' => [['producto_id' => $this->llave->id, 'cantidad' => '6']],
        ]))->assertCreated();

        $this->deleteJson("/api/compras/{$id}")->assertUnprocessable()->assertJsonValidationErrors('compra');
        // La transacción se deshizo completa: nada cambió.
        $this->assertSame('30.00', $this->existencia($this->martillo));
        $this->assertSame('3.50', $this->existencia($this->llave));
        $this->assertNull(Compra::find($id)->deleted_at);
    }

    public function test_busca_filtra_y_pagina(): void
    {
        $this->comprar();
        $this->comprar([
            'proveedor_id' => $this->provAceros->id, 'numero_factura_proveedor' => '000-001-01-00000778',
            'fecha' => now()->subDays(10)->format('Y-m-d H:i'),
            'detalles' => [['producto_id' => $this->llave->id, 'cantidad' => '2', 'costo_unitario' => '100']],
        ]);

        $this->getJson('/api/compras?q=778')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.total', '200.00');
        $this->getJson('/api/compras?q=aceros')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.lineas', 1);
        $this->getJson('/api/compras?q=martillo')->assertJsonPath('meta.total', 1);
        $this->getJson("/api/compras?proveedor_id={$this->provTruper->id}")->assertJsonPath('meta.total', 1);
        $this->getJson('/api/compras?fecha_hasta='.now()->subDays(5)->toDateString())
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.numero_factura_proveedor', '000-001-01-00000778');
        $this->getJson('/api/compras?per_page=10')->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('data.0.numero_factura_proveedor', '000-001-01-00000001'); // más reciente primero
        $this->getJson('/api/compras?fecha_desde=2026-02-01&fecha_hasta=2026-01-01')
            ->assertUnprocessable()->assertJsonValidationErrors('fecha_hasta');
    }

    public function test_solo_productos_de_las_categorias_que_surte_el_proveedor(): void
    {
        // Aceros del Norte pasa a surtir solo una categoría nueva: ni el martillo ni la llave son de ella.
        $this->comoActor($this->usuario, fn () => $this->provAceros->categorias()->sync([
            Categoria::create(['nombre' => 'Pintura'])->id,
        ]));
        Sanctum::actingAs($this->usuario);

        $this->postJson('/api/compras', $this->datosCompra(['proveedor_id' => $this->provAceros->id]))
            ->assertUnprocessable()->assertJsonValidationErrors(['detalles.0.producto_id' => 'no surte']);
        $this->assertSame('10.00', $this->existencia($this->martillo)); // nada cambió

        // El buscador de la compra solo ofrece lo que surte el proveedor elegido.
        $this->getJson('/api/buscar/productos?q=martillo&proveedor_id='.$this->provAceros->id)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/buscar/productos?q=martillo&proveedor_id='.$this->provTruper->id)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/buscar/proveedores?q=aceros')->assertJsonPath('data.0.detalle', '08019015555502 · Surte: Pintura');
    }
}
