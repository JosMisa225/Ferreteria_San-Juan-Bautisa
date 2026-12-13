<?php

namespace Tests\Feature\Cai;

use App\Models\Cai;
use App\Models\User;
use App\Services\VentaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Ventas\ConDatosDeVenta;
use Tests\TestCase;

class CaiApiTest extends TestCase
{
    use ConDatosDeVenta;
    use RefreshDatabase;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = $this->crearUsuario();
    }

    /** @return array<string, mixed> */
    private function datosCai(array $cambios = []): array
    {
        return array_merge([
            'codigo' => 'abc123-def456',
            'establecimiento' => '000',
            'punto_emision' => '001',
            'tipo_documento' => '01',
            'rango_inicial' => 1,
            'rango_final' => 100,
            'fecha_limite_emision' => now()->addYear()->toDateString(),
            'activo' => true,
        ], $cambios);
    }

    private function crear(array $cambios = []): array
    {
        Sanctum::actingAs($this->usuario);

        return $this->postJson('/api/cai', $this->datosCai($cambios))->assertCreated()->json('data');
    }

    /** Emite $n facturas con el CAI activo (vende 1 martillo cada vez). */
    private function facturar(int $n): void
    {
        $this->prepararVentas($this->usuario);
        $this->comoActor($this->usuario, function () use ($n) {
            for ($i = 0; $i < $n; $i++) {
                app(VentaService::class)->crear([
                    'metodo_pago_id' => $this->efectivo->id,
                    'monto_recibido' => 100000,
                    'detalles' => [['producto_id' => $this->martillo->id, 'cantidad' => 1]],
                ]);
            }
        });
        Sanctum::actingAs($this->usuario);
    }

    public function test_requiere_token(): void
    {
        $this->getJson('/api/cai')->assertUnauthorized();
        $this->postJson('/api/cai', [])->assertUnauthorized();
    }

    public function test_crea_con_auditoria_y_solo_uno_activo(): void
    {
        $primero = $this->crear(['created_by' => 999]);

        $this->assertSame('ABC123-DEF456', $primero['codigo']);
        $this->assertSame('Activo', $primero['situacion']);
        $this->assertSame(100, $primero['disponibles']);
        $this->assertSame('000-001-01-00000001', $primero['siguiente_numero']);
        $this->assertSame($this->usuario->id, $primero['created_by']);

        $segundo = $this->crear(['codigo' => 'NUEVO-1', 'rango_inicial' => 101, 'rango_final' => 200]);

        $this->assertTrue($segundo['activo']);
        $this->assertSame(1, Cai::where('activo', true)->count());
        $this->assertFalse(Cai::find($primero['id'])->activo);
        $this->assertSame($this->usuario->id, Cai::find($primero['id'])->updated_by);
    }

    public function test_validaciones_de_formato_y_codigo_unico(): void
    {
        $this->crear();

        $this->postJson('/api/cai', $this->datosCai([
            'codigo' => 'ABC123-DEF456', 'establecimiento' => '1', 'punto_emision' => 'abc',
            'tipo_documento' => '1', 'rango_inicial' => 50, 'rango_final' => 10,
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'codigo', 'establecimiento', 'punto_emision', 'tipo_documento', 'rango_final',
        ]);
        $this->postJson('/api/cai', $this->datosCai(['codigo' => 'CON ESPACIO']))
            ->assertUnprocessable()->assertJsonValidationErrors('codigo');
    }

    public function test_rechaza_rangos_cruzados_del_mismo_punto(): void
    {
        $this->crear();

        $this->postJson('/api/cai', $this->datosCai(['codigo' => 'OTRO', 'rango_inicial' => 100, 'rango_final' => 300]))
            ->assertUnprocessable()->assertJsonValidationErrors('rango_inicial');

        // Otro punto de emisión sí puede usar el mismo rango.
        $this->postJson('/api/cai', $this->datosCai(['codigo' => 'OTRO', 'punto_emision' => '002']))->assertCreated();
    }

    public function test_no_activa_un_cai_vencido(): void
    {
        $this->postJson('/api/cai', $this->datosCai(['fecha_limite_emision' => now()->subDay()->toDateString()]))
            ->assertUnauthorized(); // sin token todavía

        Sanctum::actingAs($this->usuario);
        $this->postJson('/api/cai', $this->datosCai(['fecha_limite_emision' => now()->subDay()->toDateString()]))
            ->assertUnprocessable()->assertJsonValidationErrors('activo');

        $id = $this->crear(['activo' => false, 'fecha_limite_emision' => now()->subDay()->toDateString()])['id'];
        $this->getJson("/api/cai/{$id}")->assertJsonPath('data.situacion', 'Vencido');
        $this->postJson("/api/cai/{$id}/activar")->assertUnprocessable()->assertJsonValidationErrors('activo');
    }

    public function test_con_facturas_protege_datos_fiscales(): void
    {
        $id = $this->crear()['id'];
        $this->facturar(3);

        $this->getJson("/api/cai/{$id}")
            ->assertJsonPath('data.ultimo_correlativo', 3)
            ->assertJsonPath('data.usados', 3)
            ->assertJsonPath('data.disponibles', 97);

        $this->putJson("/api/cai/{$id}", $this->datosCai(['codigo' => 'CAMBIADO', 'rango_inicial' => 2]))
            ->assertUnprocessable()->assertJsonValidationErrors(['codigo', 'rango_inicial']);
        $this->putJson("/api/cai/{$id}", $this->datosCai(['rango_final' => 2]))
            ->assertUnprocessable()->assertJsonValidationErrors('rango_final');

        // Ampliar el rango final y cambiar la fecha sí se permite.
        $this->putJson("/api/cai/{$id}", $this->datosCai(['rango_final' => 500, 'fecha_limite_emision' => now()->addMonths(6)->toDateString()]))
            ->assertOk()->assertJsonPath('data.disponibles', 497);

        $this->deleteJson("/api/cai/{$id}")->assertUnprocessable()->assertJsonValidationErrors('cai');
    }

    public function test_activar_y_agotado(): void
    {
        $id = $this->crear(['rango_final' => 2])['id'];
        $otro = $this->crear(['codigo' => 'RESERVA', 'rango_inicial' => 3, 'rango_final' => 10, 'activo' => false])['id'];
        $this->facturar(2);

        $this->getJson("/api/cai/{$id}")->assertJsonPath('data.situacion', 'Agotado')
            ->assertJsonPath('data.siguiente_numero', null);

        $this->postJson("/api/cai/{$otro}/activar")->assertOk()->assertJsonPath('data.situacion', 'Activo');
        $this->assertFalse(Cai::find($id)->activo);
        $this->postJson("/api/cai/{$id}/activar")->assertUnprocessable()->assertJsonValidationErrors('cai');
    }

    public function test_elimina_sin_facturas_y_restaura_inactivo(): void
    {
        $id = $this->crear()['id'];

        $this->deleteJson("/api/cai/{$id}")->assertNoContent();
        $this->getJson("/api/cai/{$id}")->assertNotFound();
        $this->assertSame($this->usuario->id, Cai::withTrashed()->find($id)->deleted_by);
        $this->getJson('/api/cai?ver=eliminados')->assertJsonPath('meta.total', 1);

        // El código sigue ocupado aunque esté en la papelera.
        $this->postJson('/api/cai', $this->datosCai(['punto_emision' => '005']))
            ->assertUnprocessable()->assertJsonValidationErrors('codigo');

        $this->postJson("/api/cai/{$id}/restaurar")->assertOk()
            ->assertJsonPath('data.activo', false)->assertJsonPath('data.deleted_by', null);
    }

    public function test_busca_y_filtra_por_situacion(): void
    {
        $this->crear(['activo' => false]);
        $this->crear(['codigo' => 'XYZ-2', 'punto_emision' => '002']);
        $this->crear(['codigo' => 'VIEJO-3', 'punto_emision' => '003', 'activo' => false, 'fecha_limite_emision' => '2025-01-31']);

        $this->getJson('/api/cai?q=xyz')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.codigo', 'XYZ-2');
        $this->getJson('/api/cai?q=000-003')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.codigo', 'VIEJO-3');
        $this->getJson('/api/cai?situacion=activo')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/cai?situacion=inactivo')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/cai?situacion=vencido')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/cai?situacion=otra')->assertUnprocessable();
        $this->getJson('/api/cai?per_page=10')->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('data.0.codigo', 'XYZ-2'); // el activo primero
    }
}
