<?php

namespace Tests\Feature\Cai;

use App\Models\Cai;
use App\Models\User;
use App\Services\VentaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Ventas\ConDatosDeVenta;
use Tests\TestCase;

class CaiWebTest extends TestCase
{
    use ConDatosDeVenta;
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->usuario = $this->crearUsuario();
    }

    /** @return array<string, mixed> */
    private function formulario(array $cambios = []): array
    {
        return array_merge([
            'codigo' => 'WEB-0001',
            'establecimiento' => '000',
            'punto_emision' => '001',
            'tipo_documento' => '01',
            'rango_inicial' => '1',
            'rango_final' => '5000',
            'fecha_limite_emision' => now()->addYear()->toDateString(),
            'activo' => '1',
        ], $cambios);
    }

    public function test_requiere_sesion(): void
    {
        $this->get('/cai')->assertRedirect(route('login'));
        $this->post('/cai', [])->assertRedirect(route('login'));
    }

    public function test_crea_desde_formulario_y_casilla_sin_marcar_es_inactivo(): void
    {
        $this->actingAs($this->usuario)->get('/cai/create')->assertOk()->assertSee('value="000"', false);

        $this->post('/cai', $this->formulario())->assertRedirect(route('cai.show', Cai::firstOrFail()->id));

        $datos = $this->formulario(['codigo' => 'WEB-0002', 'punto_emision' => '002']);
        unset($datos['activo']);
        $this->post('/cai', $datos);
        $this->assertFalse(Cai::where('codigo', 'WEB-0002')->firstOrFail()->activo);

        $this->get(route('cai.show', Cai::firstOrFail()->id))->assertOk()
            ->assertSee('000-001-01-00000001')->assertSee('todavía no tiene facturas');
    }

    public function test_editar_con_facturas_bloquea_datos_fiscales(): void
    {
        $this->actingAs($this->usuario)->post('/cai', $this->formulario());
        $cai = Cai::firstOrFail();
        $this->prepararVentas($this->usuario);
        $this->comoActor($this->usuario, fn () => app(VentaService::class)->crear([
            'metodo_pago_id' => $this->efectivo->id,
            'monto_recibido' => 100000,
            'detalles' => [['producto_id' => $this->martillo->id, 'cantidad' => 1]],
        ]));

        $this->actingAs($this->usuario)->get(route('cai.edit', $cai->id))->assertOk()
            ->assertSee('ya tiene facturas')->assertSee('readonly', false);
        $this->get(route('cai.show', $cai->id))->assertSee('Venta #')->assertDontSee('>Eliminar<', false);

        $this->from(route('cai.edit', $cai->id))
            ->put(route('cai.update', $cai->id), $this->formulario(['codigo' => 'OTRO']))
            ->assertRedirect(route('cai.edit', $cai->id))->assertSessionHasErrors('codigo');
    }

    public function test_listado_parcial_activar_y_papelera(): void
    {
        $this->actingAs($this->usuario)->post('/cai', $this->formulario());
        $this->post('/cai', $this->formulario(['codigo' => 'WEB-0002', 'punto_emision' => '002', 'activo' => '0']));
        $segundo = Cai::where('codigo', 'WEB-0002')->firstOrFail();

        $this->get('/cai?q=web-0002', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('WEB-0002')->assertDontSee('WEB-0001')->assertDontSee('<html', false);

        $this->from('/cai')->post(route('cai.activar', $segundo->id))->assertRedirect('/cai');
        $this->assertTrue($segundo->fresh()->activo);
        $this->assertFalse(Cai::where('codigo', 'WEB-0001')->first()->activo);

        $this->delete(route('cai.destroy', $segundo->id))->assertRedirect(route('cai.index'));
        $this->get('/cai?ver=eliminados')->assertSee('Restaurar');
    }
}
