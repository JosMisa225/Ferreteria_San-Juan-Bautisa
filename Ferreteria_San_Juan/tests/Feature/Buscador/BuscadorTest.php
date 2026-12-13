<?php

namespace Tests\Feature\Buscador;

use App\Models\User;
use App\Services\DireccionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Ventas\ConDatosDeVenta;
use Tests\TestCase;

/** Búsquedas de los formularios (/buscar/...): web y API, con permisos por rol. */
class BuscadorTest extends TestCase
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

    public function test_requiere_sesion(): void
    {
        $this->getJson('/buscar/productos?q=martillo')->assertUnauthorized();
        $this->getJson('/api/buscar/productos?q=martillo')->assertUnauthorized();
    }

    public function test_productos_por_codigo_o_nombre_con_precio_y_existencia(): void
    {
        $this->actingAs($this->usuario)->getJson('/buscar/productos?q=llave ajus')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->llave->id)
            ->assertJsonPath('data.0.datos.existencia', '5')
            ->assertJsonPath('data.0.datos.precio', '240.00');

        $this->getJson('/buscar/productos?q=HER-002')->assertJsonPath('data.0.id', $this->llave->id);
        // Los comodines de LIKE se buscan como texto.
        $this->getJson('/buscar/productos?q=%25')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_clientes_por_nombre_o_documento_y_sus_direcciones(): void
    {
        Sanctum::actingAs($this->usuario);
        $this->getJson('/api/buscar/clientes?q=0601199500101')->assertOk()
            ->assertJsonPath('data.0.id', $this->cliente->id)
            ->assertJsonPath('data.0.texto', 'María Rodríguez');

        $this->getJson('/api/buscar/direcciones?cliente_id='.$this->cliente->id)->assertOk()->assertJsonCount(0, 'data');
        $this->comoActor($this->usuario, fn () => app(DireccionService::class)->crear([
            'cliente_id' => $this->cliente->id, 'direccion' => 'Barrio El Centro', 'ciudad' => 'Choluteca',
        ]));
        Sanctum::actingAs($this->usuario);
        $this->getJson('/api/buscar/direcciones?cliente_id='.$this->cliente->id)->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.texto', fn ($texto) => str_contains($texto, 'Barrio El Centro'));
    }

    public function test_cada_rol_busca_solo_lo_que_usa(): void
    {
        $this->actingAs($this->crearUsuario(rol: 'Bodeguero'));
        $this->getJson('/buscar/productos?q=a')->assertOk();
        $this->getJson('/buscar/proveedores?q=a')->assertForbidden(); // proveedores: solo el Administrador
        $this->getJson('/buscar/clientes?q=a')->assertForbidden();

        $this->actingAs($this->crearUsuario(rol: 'Cajero/Vendedor'));
        $this->getJson('/buscar/clientes?q=a')->assertOk();
        $this->getJson('/buscar/proveedores?q=a')->assertForbidden();
    }
}
