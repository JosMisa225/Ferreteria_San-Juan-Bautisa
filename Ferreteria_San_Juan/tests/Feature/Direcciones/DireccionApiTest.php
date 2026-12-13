<?php

namespace Tests\Feature\Direcciones;

use App\Models\Cliente;
use App\Models\DireccionCliente;
use App\Models\Empresa;
use App\Models\Persona;
use App\Models\Telefono;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DireccionApiTest extends TestCase
{
    use RefreshDatabase;

    private User $a;

    private User $b;

    private Cliente $ana;

    private Cliente $sur;

    protected function setUp(): void
    {
        parent::setUp();
        $this->a = $this->crearUsuario();
        $this->b = $this->crearUsuario();

        Auth::setUser($this->a);
        $this->ana = Cliente::create(['persona_id' => Persona::create(['dni' => '0601199912345', 'primer_nombre' => 'Ana', 'primer_apellido' => 'López', 'fecha_nacimiento' => '1990-01-01'])->id]);
        $this->sur = Cliente::create(['empresa_id' => Empresa::create(['razon_social' => 'Constructora El Sur', 'rtn' => '06019012345678'])->id]);
        Auth::forgetGuards();
    }

    /** @return array<string, mixed> */
    private function datos(array $cambios = []): array
    {
        return array_merge([
            'cliente_id' => $this->ana->id, 'direccion' => '  Barrio   El Centro, casa 12 ',
            'referencia' => 'Frente al parque', 'ciudad' => 'Choluteca',
        ], $cambios);
    }

    public function test_sin_token_responde_401(): void
    {
        $this->getJson('/api/direcciones')->assertStatus(401);
        $this->postJson('/api/direcciones', $this->datos())->assertStatus(401);
        $this->assertSame(0, DireccionCliente::withTrashed()->count());
    }

    public function test_crea_direccion_limpia_con_auditoria_del_token(): void
    {
        Sanctum::actingAs($this->a);

        $this->postJson('/api/direcciones', $this->datos(['created_by' => $this->b->id]))
            ->assertCreated()
            ->assertJsonPath('data.direccion', 'Barrio El Centro, casa 12')
            ->assertJsonPath('data.cliente.nombre', 'Ana López')
            ->assertJsonPath('data.texto', 'Barrio El Centro, casa 12, Choluteca (Frente al parque)')
            ->assertJsonPath('data.created_by', $this->a->id);
    }

    public function test_valida_campos_y_cliente_activo(): void
    {
        Sanctum::actingAs($this->a);
        $this->postJson('/api/direcciones', ['cliente_id' => 999, 'direccion' => 'ab', 'ciudad' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cliente_id', 'direccion', 'ciudad']);

        Auth::setUser($this->a);
        $this->sur->delete();
        Sanctum::actingAs($this->a);
        $this->postJson('/api/direcciones', $this->datos(['cliente_id' => $this->sur->id]))
            ->assertJsonValidationErrors('cliente_id');
    }

    public function test_listado_busca_por_cliente_y_filtra_por_ciudad(): void
    {
        Sanctum::actingAs($this->a);
        $this->postJson('/api/direcciones', $this->datos())->assertCreated();
        $this->postJson('/api/direcciones', $this->datos(['cliente_id' => $this->sur->id, 'direccion' => 'Col. Las Palmas', 'ciudad' => 'San Marcos de Colón', 'referencia' => null]))->assertCreated();

        $this->getJson('/api/direcciones?q=constructora')->assertJsonCount(1, 'data')->assertJsonPath('data.0.direccion', 'Col. Las Palmas');
        $this->getJson('/api/direcciones?ciudad=Choluteca')->assertJsonCount(1, 'data')->assertJsonPath('data.0.cliente.id', $this->ana->id);
        $this->getJson('/api/direcciones?cliente_id='.$this->sur->id)->assertJsonCount(1, 'data');
        $this->getJson('/api/direcciones?per_page=7')->assertJsonValidationErrors('per_page');
    }

    public function test_actualiza_sin_cambiar_cliente_y_registra_editor(): void
    {
        Sanctum::actingAs($this->a);
        $id = $this->postJson('/api/direcciones', $this->datos())->json('data.id');

        Sanctum::actingAs($this->b);
        $this->putJson("/api/direcciones/$id", ['cliente_id' => $this->sur->id, 'direccion' => 'Barrio La Esperanza', 'ciudad' => 'Choluteca'])
            ->assertOk()
            ->assertJsonPath('data.cliente.id', $this->ana->id)
            ->assertJsonPath('data.referencia', null)
            ->assertJsonPath('data.updated_by', $this->b->id);
    }

    public function test_papelera_y_restaurar_exige_cliente_activo(): void
    {
        Sanctum::actingAs($this->a);
        $id = $this->postJson('/api/direcciones', $this->datos())->json('data.id');

        $this->deleteJson("/api/direcciones/$id")->assertNoContent();
        $this->assertSame($this->a->id, DireccionCliente::withTrashed()->find($id)->deleted_by);
        $this->getJson('/api/direcciones?ver=eliminados')->assertJsonCount(1, 'data');

        Auth::setUser($this->a);
        $this->ana->delete();
        Sanctum::actingAs($this->a);
        $this->postJson("/api/direcciones/$id/restaurar")->assertJsonValidationErrors('direccion');

        Auth::setUser($this->a);
        $this->ana->restore();
        Sanctum::actingAs($this->a);
        $this->postJson("/api/direcciones/$id/restaurar")->assertOk()->assertJsonPath('data.deleted_at', null);
    }

    public function test_cliente_guarda_telefonos_y_los_sincroniza(): void
    {
        Sanctum::actingAs($this->a);
        $id = $this->postJson('/api/clientes', [
            'tipo' => 'natural', 'dni' => '0601199800111', 'primer_nombre' => 'Pedro', 'primer_apellido' => 'Cruz', 'fecha_nacimiento' => '1990-01-01',
            'telefonos' => [' 9999  1111 ', '', '2782-0000'],
        ])->assertCreated()->assertJsonPath('data.telefonos', ['9999-1111', '2782-0000'])->json('data.id');

        $this->getJson('/api/clientes?q=2782')->assertJsonCount(1, 'data');

        $this->putJson("/api/clientes/$id", [
            'dni' => '0601199800111', 'primer_nombre' => 'Pedro', 'primer_apellido' => 'Cruz', 'fecha_nacimiento' => '1990-01-01', 'telefonos' => ['2782-0000', '+504 3333-4444'],
        ])->assertOk()->assertJsonPath('data.telefonos', ['2782-0000', '3333-4444']);

        $quitado = Telefono::onlyTrashed()->where('numero', '9999-1111')->firstOrFail();
        $this->assertSame($this->a->id, $quitado->deleted_by);

        $this->postJson('/api/clientes', [
            'tipo' => 'natural', 'dni' => '0601199800112', 'primer_nombre' => 'X', 'primer_apellido' => 'Y', 'fecha_nacimiento' => '1990-01-01', 'telefonos' => ['abc', '2782-0000', '2782-0000'],
        ])->assertJsonValidationErrors(['telefonos.0', 'telefonos.1']);
    }
}
