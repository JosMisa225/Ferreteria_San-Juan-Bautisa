<?php

namespace Tests\Feature\Cotizaciones;

use App\Models\Cotizacion;
use App\Models\DetalleCotizacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CotizacionApiTest extends TestCase
{
    use ConDatosDeCotizacion;
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = $this->crearUsuario();
        $this->prepararDatos($this->usuario);
    }

    private function crear(array $cambios = []): array
    {
        Sanctum::actingAs($this->usuario);

        return $this->postJson('/api/cotizaciones', $this->datosCotizacion($cambios))->assertCreated()->json('data');
    }

    public function test_requiere_token(): void
    {
        $this->getJson('/api/cotizaciones')->assertUnauthorized();
        $this->postJson('/api/cotizaciones', [])->assertUnauthorized();
    }

    public function test_crea_con_lineas_codigo_empleado_estado_total_y_auditoria(): void
    {
        $data = $this->crear(['created_by' => 999, 'empleado_id' => 999, 'codigo' => 'X']);

        $this->assertSame('COT-000001', $data['codigo']);
        $this->assertSame('Pendiente', $data['estado']['nombre']);
        $this->assertSame($this->usuario->empleado_id, $data['empleado']['id']);
        $this->assertSame('731.00', $data['total']); // 2×185.50 + 1.5×240
        $this->assertCount(2, $data['detalles']);
        $this->assertSame($this->usuario->id, $data['created_by']);
        $this->assertSame(2, DetalleCotizacion::where('created_by', $this->usuario->id)->count());

        $this->assertSame('COT-000002', $this->crear()['codigo']);
    }

    public function test_validaciones(): void
    {
        Sanctum::actingAs($this->usuario);

        $this->postJson('/api/cotizaciones', $this->datosCotizacion(['detalles' => []]))
            ->assertUnprocessable()->assertJsonValidationErrors('detalles');
        $this->postJson('/api/cotizaciones', $this->datosCotizacion(['fecha_vencimiento' => '2026-12-01']))
            ->assertUnprocessable()->assertJsonValidationErrors('fecha_vencimiento');
        $this->postJson('/api/cotizaciones', $this->datosCotizacion(['detalles' => [
            ['producto_id' => $this->martillo->id, 'cantidad' => '0', 'precio_unitario' => '-1'],
            ['producto_id' => $this->martillo->id, 'cantidad' => '1', 'precio_unitario' => '1'],
        ]]))->assertUnprocessable()->assertJsonValidationErrors([
            'detalles.0.cantidad', 'detalles.0.producto_id',
        ]);

        // Producto en la papelera: no se puede cotizar.
        $this->comoActor($this->usuario, fn () => $this->llave->delete());
        Sanctum::actingAs($this->usuario);
        $this->postJson('/api/cotizaciones', $this->datosCotizacion())
            ->assertUnprocessable()->assertJsonValidationErrors('detalles.1.producto_id');
        $this->assertSame(0, Cotizacion::withTrashed()->count());
    }

    public function test_actualiza_lineas_y_estado_con_auditoria(): void
    {
        $id = $this->crear()['id'];
        $editor = $this->crearUsuario();
        Sanctum::actingAs($editor);

        $data = $this->putJson("/api/cotizaciones/{$id}", $this->datosCotizacion([
            'estado_cotizacion_id' => $this->estado('Aprobada')->id,
            'observacion' => null,
            'detalles' => [['producto_id' => $this->llave->id, 'cantidad' => '3', 'precio_unitario' => '230']],
        ]))->assertOk()->json('data');

        $this->assertSame('Aprobada', $data['estado']['nombre']);
        $this->assertSame('720.00', $data['total']); // 3 × 240: el precio enviado (230) se ignora
        $this->assertCount(1, $data['detalles']);
        $this->assertNull($data['observacion']);
        $this->assertSame($editor->id, $data['updated_by']);
        // Las líneas anteriores quedan en la papelera con su responsable.
        $this->assertSame(2, DetalleCotizacion::onlyTrashed()->where('deleted_by', $editor->id)->count());

        $this->assertSame('108.00', $data['impuesto']);
        $this->assertSame('828.00', $data['total_con_isv']);

        // Ya no está pendiente: no se puede editar.
        $this->putJson("/api/cotizaciones/{$id}", $this->datosCotizacion(['estado_cotizacion_id' => $this->estado('Pendiente')->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('cotizacion');
    }

    public function test_no_permite_elegir_convertida(): void
    {
        $id = $this->crear()['id'];

        $this->putJson("/api/cotizaciones/{$id}", $this->datosCotizacion(['estado_cotizacion_id' => $this->estado('Vendida')->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('estado_cotizacion_id');
    }

    public function test_elimina_restaura_y_papelera(): void
    {
        $id = $this->crear()['id'];

        $this->deleteJson("/api/cotizaciones/{$id}")->assertNoContent();
        $this->getJson("/api/cotizaciones/{$id}")->assertNotFound();
        $this->assertSame($this->usuario->id, Cotizacion::withTrashed()->find($id)->deleted_by);
        $this->getJson('/api/cotizaciones?ver=eliminados')->assertOk()->assertJsonPath('meta.total', 1);

        $this->postJson("/api/cotizaciones/{$id}/restaurar")->assertOk()->assertJsonPath('data.deleted_by', null);
        $this->getJson('/api/cotizaciones')->assertJsonPath('meta.total', 1);
    }

    public function test_no_elimina_convertida(): void
    {
        $id = $this->crear()['id'];
        $this->comoActor($this->usuario, fn () => Cotizacion::find($id)->update(['estado_cotizacion_id' => $this->estado('Vendida')->id]));
        Sanctum::actingAs($this->usuario);

        $this->deleteJson("/api/cotizaciones/{$id}")->assertUnprocessable()->assertJsonValidationErrors('cotizacion');
    }

    public function test_busca_filtra_por_estado_y_fecha_y_pagina(): void
    {
        $this->crear();
        $this->crear(['fecha' => '2026-11-01', 'fecha_vencimiento' => '2026-11-15']);
        $id = $this->crear()['id'];
        $this->putJson("/api/cotizaciones/{$id}", $this->datosCotizacion(['estado_cotizacion_id' => $this->estado('Rechazada')->id]));

        $this->getJson('/api/cotizaciones?q=maría rodrí')->assertJsonPath('meta.total', 3);
        $this->getJson('/api/cotizaciones?q=COT-000002')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.total', '731.00');
        $this->getJson('/api/cotizaciones?q=inexistente')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/cotizaciones?estado_cotizacion_id='.$this->estado('Rechazada')->id)->assertJsonPath('meta.total', 1);
        $this->getJson('/api/cotizaciones?fecha_desde=2026-12-01')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/cotizaciones?fecha_desde=2026-12-31&fecha_hasta=2026-12-01')
            ->assertUnprocessable()->assertJsonValidationErrors('fecha_hasta');
        $this->getJson('/api/cotizaciones?per_page=10&q=maría')
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('data.0.codigo', 'COT-000003'); // más recientes primero
    }

    public function test_cambiar_solo_las_lineas_registra_la_ultima_edicion(): void
    {
        $creada = $this->crear();
        $editor = $this->crearUsuario();
        Sanctum::actingAs($editor);

        // Mismos datos de encabezado; solo cambia la cantidad de una línea.
        $datos = $this->datosCotizacion([
            'estado_cotizacion_id' => $this->estado('Pendiente')->id,
            'detalles' => [['producto_id' => $this->llave->id, 'cantidad' => '9', 'precio_unitario' => '230']],
        ]);
        $this->putJson("/api/cotizaciones/{$creada['id']}", $datos)->assertOk()->assertJsonPath('data.updated_by', $editor->id);
    }
}
