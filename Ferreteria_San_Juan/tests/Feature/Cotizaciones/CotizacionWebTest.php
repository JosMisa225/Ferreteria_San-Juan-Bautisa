<?php

namespace Tests\Feature\Cotizaciones;

use App\Models\Cotizacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CotizacionWebTest extends TestCase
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

    public function test_requiere_sesion(): void
    {
        $this->get('/cotizaciones')->assertRedirect(route('login'));
        $this->post('/cotizaciones', [])->assertRedirect(route('login'));
    }

    public function test_crea_ignorando_filas_vacias_y_muestra_detalle(): void
    {
        $datos = $this->datosCotizacion();
        $datos['detalles'][] = ['producto_id' => '', 'cantidad' => '', 'precio_unitario' => ''];

        $respuesta = $this->actingAs($this->usuario)->post('/cotizaciones', $datos);

        $cotizacion = Cotizacion::firstOrFail();
        $respuesta->assertRedirect(route('cotizaciones.show', $cotizacion->id))->assertSessionHas('status');
        $this->assertCount(2, $cotizacion->detalles);

        $this->get(route('cotizaciones.show', $cotizacion->id))
            ->assertOk()->assertSee('COT-000001')->assertSee('María Rodríguez')->assertSee('L 731.00');
    }

    public function test_formularios_y_errores_por_linea(): void
    {
        $this->actingAs($this->usuario)->get('/cotizaciones/create')
            ->assertOk()->assertSee('name="detalles[0][producto_id]"', false)->assertSee('data-plantilla-linea', false)
            ->assertDontSee('[precio_unitario]', false); // el precio no se edita: es el del producto

        $this->from('/cotizaciones/create')->post('/cotizaciones', $this->datosCotizacion(['detalles' => [
            ['producto_id' => $this->martillo->id, 'cantidad' => '', 'precio_unitario' => '10'],
        ]]))->assertRedirect('/cotizaciones/create')->assertSessionHasErrors('detalles.0.cantidad');
    }

    public function test_editar_solo_pendientes(): void
    {
        $this->actingAs($this->usuario)->post('/cotizaciones', $this->datosCotizacion());
        $cotizacion = Cotizacion::firstOrFail();

        $this->get(route('cotizaciones.edit', $cotizacion->id))->assertOk()->assertDontSee('>Vendida<', false);

        $this->put(route('cotizaciones.update', $cotizacion->id), $this->datosCotizacion([
            'estado_cotizacion_id' => $this->estado('Aprobada')->id,
        ]))->assertRedirect(route('cotizaciones.show', $cotizacion->id));

        $this->get(route('cotizaciones.edit', $cotizacion->id))
            ->assertRedirect(route('cotizaciones.show', $cotizacion->id))->assertSessionHasErrors('cotizacion');
    }

    public function test_listado_parcial_al_escribir_y_papelera(): void
    {
        $this->actingAs($this->usuario)->post('/cotizaciones', $this->datosCotizacion());
        $cotizacion = Cotizacion::firstOrFail();

        $this->get('/cotizaciones?q=rodríguez', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('COT-000001')->assertDontSee('<html', false);
        $this->get('/cotizaciones')->assertOk()->assertSee('data-list-form', false);

        $this->delete(route('cotizaciones.destroy', $cotizacion->id))->assertRedirect(route('cotizaciones.index'));
        $this->get('/cotizaciones?ver=eliminados')->assertSee('Restaurar');
        $this->post(route('cotizaciones.restore', $cotizacion->id))->assertRedirect(route('cotizaciones.show', $cotizacion->id));
    }

    public function test_vence_sola_al_pasar_su_fecha_y_ya_no_se_vende(): void
    {
        $this->actingAs($this->usuario)->post('/cotizaciones', $this->datosCotizacion())->assertSessionHasNoErrors();
        $cotizacion = Cotizacion::firstOrFail();
        $editor = $cotizacion->updated_by;

        // Rechazada se elige a mano; Vencida y Vendida no aparecen al editar.
        $this->get(route('cotizaciones.edit', $cotizacion->id))->assertOk()->assertSee('Rechazada')->assertDontSee('>Vencida<', false);

        $this->travelTo(now()->addMonths(2));
        $this->get(route('cotizaciones.show', $cotizacion->id))->assertOk()->assertSee('Vencida')->assertDontSee('Convertir en venta');
        $this->assertSame('Vencida', $cotizacion->refresh()->estado->nombre);
        $this->assertSame($editor, $cotizacion->updated_by); // la venció el sistema, no un usuario

        $this->assertFalse($cotizacion->sePuedeConvertir());
        // Una Aprobada con la fecha pasada tampoco se vende, aunque aún no la haya revisado la tarea.
        $cotizacion->update(['estado_cotizacion_id' => $this->estado('Aprobada')->id]);
        $this->assertFalse($cotizacion->refresh()->sePuedeConvertir());
        $this->artisan('cotizaciones:vencer')->expectsOutput('1 cotizaciones vencidas.')->assertSuccessful();
    }
}
