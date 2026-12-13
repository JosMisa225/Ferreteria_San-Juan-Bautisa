<?php

namespace Tests\Feature\Reportes;

use App\Models\Rol;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Ventas\ConDatosDeVenta;
use Tests\TestCase;

/** Reportes del administrador (web y API). */
class ReporteTest extends TestCase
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

    /** Dos ventas pagadas (efectivo y tarjeta) y una anulada. */
    private function vender(): void
    {
        Sanctum::actingAs($this->usuario);
        $this->postJson('/api/ventas', $this->datosVenta())->assertCreated();
        $this->postJson('/api/ventas', $this->datosVenta([
            'metodo_pago_id' => $this->tarjeta->id,
            'detalles' => [['producto_id' => $this->martillo->id, 'cantidad' => '1']],
        ]))->assertCreated();
        $anulada = $this->postJson('/api/ventas', $this->datosVenta([
            'detalles' => [['producto_id' => $this->llave->id, 'cantidad' => '1']],
        ]))->json('data.id');
        $this->postJson("/api/ventas/$anulada/anular", ['motivo' => 'Cobro duplicado'])->assertOk();
    }

    public function test_api_resume_ventas_pagadas_y_aparta_las_anuladas(): void
    {
        $this->vender();
        $pagadas = Venta::whereHas('estado', fn ($e) => $e->where('nombre', Venta::PAGADA))->get();
        $vendido = round((float) $pagadas->sum('total'), 2);

        $r = $this->getJson('/api/reportes')->assertOk()
            ->assertJsonPath('data.desde', today()->startOfMonth()->toDateString())
            ->assertJsonPath('data.hasta', today()->toDateString())
            ->assertJsonPath('data.resumen.ventas', 2)
            ->assertJsonPath('data.resumen.anuladas', 1)
            ->json('data');

        $this->assertEqualsWithDelta($vendido, $r['resumen']['vendido'], 0.001);
        $this->assertEqualsWithDelta(round($vendido / 2, 2), $r['resumen']['ticket_promedio'], 0.001);
        $this->assertCount(1, $r['ventas_por_dia']);
        $this->assertSame(['Efectivo', 'Tarjeta'], collect($r['por_metodo'])->sortBy('nombre')->pluck('nombre')->values()->all());
        $this->assertCount(1, $r['por_empleado']);
        $this->assertSame(2, $r['por_empleado'][0]['cantidad']);
        // Martillo: 2 + 1 vendidos; la llave anulada no cuenta (solo 1.5 de la primera venta).
        $this->assertSame('Martillo', explode(' ', $r['mas_vendidos'][0]['nombre'])[0]);
        $this->assertEqualsWithDelta(3, $r['mas_vendidos'][0]['cantidad'], 0.001);
        $this->assertEqualsWithDelta(1.5, $r['mas_vendidos'][1]['cantidad'], 0.001);
        $this->assertArrayHasKey('total', $r['existencia_baja']);
    }

    public function test_filtra_por_fechas_y_valida_el_rango(): void
    {
        $this->vender();
        $ayer = today()->subDay()->toDateString();
        $this->getJson("/api/reportes?desde=$ayer&hasta=$ayer")->assertOk()
            ->assertJsonPath('data.resumen.ventas', 0)->assertJsonPath('data.ventas_por_dia', []);

        $manana = today()->addDay()->toDateString();
        $this->getJson("/api/reportes?hasta=$manana")->assertJsonValidationErrors('hasta');
        $this->getJson('/api/reportes?desde='.today()->toDateString()."&hasta=$ayer")->assertJsonValidationErrors('hasta');
        $this->getJson('/api/reportes?desde='.today()->subYears(2)->toDateString())->assertJsonValidationErrors('hasta');
        $this->getJson('/api/reportes?desde=13/12/2026')->assertJsonValidationErrors('desde');
    }

    public function test_pantalla_y_solo_administrador(): void
    {
        $this->vender();
        $this->actingAs($this->usuario)->get(route('reportes.index'))->assertOk()
            ->assertSee('Productos más vendidos')->assertSee('Imprimir')->assertSee('Martillo');
        $this->get(route('dashboard'))->assertSee(route('reportes.index'), false);
        $this->get(route('reportes.index', ['desde' => 'x']))->assertRedirect(route('reportes.index'));

        foreach ([Rol::CAJERO, Rol::BODEGUERO, Rol::REPARTIDOR] as $rol) {
            $otro = $this->crearUsuario(rol: $rol);
            $this->actingAs($otro)->get(route('reportes.index'))->assertForbidden();
            $this->get(route('dashboard'))->assertDontSee(route('reportes.index'), false);
            Sanctum::actingAs($otro);
            $this->getJson('/api/reportes')->assertForbidden();
        }
    }
}
