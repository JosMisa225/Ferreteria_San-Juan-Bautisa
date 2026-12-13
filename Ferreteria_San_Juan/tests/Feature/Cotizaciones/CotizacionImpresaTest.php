<?php

namespace Tests\Feature\Cotizaciones;

use App\Models\Cotizacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Hoja imprimible de la cotización (web) y sus datos (API). */
class CotizacionImpresaTest extends TestCase
{
    use ConDatosDeCotizacion;
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->usuario = $this->crearUsuario();
        $this->prepararDatos($this->usuario);
    }

    private function cotizacion(): Cotizacion
    {
        $this->actingAs($this->usuario)->post('/cotizaciones', $this->datosCotizacion())->assertSessionHasNoErrors();

        return Cotizacion::firstOrFail();
    }

    public function test_hoja_para_imprimir(): void
    {
        $cotizacion = $this->cotizacion();

        $this->get(route('cotizaciones.show', $cotizacion->id))->assertSee(route('cotizaciones.imprimir', $cotizacion->id));
        // Subtotal 731.00 + ISV 15 % 109.65 = 840.65
        $this->get(route('cotizaciones.imprimir', $cotizacion->id))->assertOk()
            ->assertSee('<title>Cotización COT-000001</title>', false)
            ->assertSee('María Rodríguez')->assertSee('Válida hasta: 27/12/2026')
            ->assertSee('L 731.00')->assertSee('L 109.65')->assertSee('L 840.65')
            ->assertSee('Entrega en obra')->assertSee('no es una factura');

        $this->get('/cotizaciones/999/imprimir')->assertNotFound();

        // El detalle ya muestra el ISV y el total que pagará el cliente.
        $this->get(route('cotizaciones.show', $cotizacion->id))
            ->assertSeeInOrder(['Subtotal', 'L 731.00', 'ISV (15 %)', 'L 109.65', 'Total', 'L 840.65'])
            ->assertSee(route('cotizaciones.pdf', $cotizacion->id));

        // PDF descargable (dompdf), no solo para imprimir.
        $pdf = $this->get(route('cotizaciones.pdf', $cotizacion->id))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('Cotizacion-COT-000001.pdf', $pdf->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        auth()->logout();
        $this->get(route('cotizaciones.imprimir', $cotizacion->id))->assertRedirect(route('login'));
    }

    public function test_datos_de_la_hoja_en_la_api(): void
    {
        $cotizacion = $this->cotizacion();
        Sanctum::actingAs($this->usuario);

        $this->getJson("/api/cotizaciones/{$cotizacion->id}/imprimir")->assertOk()
            ->assertJsonPath('data.codigo', 'COT-000001')
            ->assertJsonPath('data.fecha_vencimiento', '2026-12-27')
            ->assertJsonPath('data.subtotal', '731.00')
            ->assertJsonPath('data.impuesto', '109.65')
            ->assertJsonPath('data.total', '840.65')
            ->assertJsonPath('data.tasa_isv', 15)
            ->assertJsonCount(2, 'data.lineas');
    }
}
