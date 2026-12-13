<?php

namespace Tests\Feature\Clientes;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClienteApiTest extends TestCase
{
    use RefreshDatabase;

    private User $a;

    private User $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->a = $this->crearUsuario();
        $this->b = $this->crearUsuario();
    }

    /** @return array<string, mixed> */
    private function natural(array $cambios = []): array
    {
        return array_merge([
            'tipo' => 'natural', 'dni' => '0801199912345', 'primer_nombre' => 'Ana', 'primer_apellido' => 'López', 'fecha_nacimiento' => '1990-01-01',
            'sexo' => 'F', 'correo' => 'ana@example.com', 'telefonos' => ['9999-1111'],
        ], $cambios);
    }

    /** @return array<string, mixed> */
    private function juridico(array $cambios = []): array
    {
        return array_merge([
            'tipo' => 'juridico', 'razon_social' => 'Constructora El Sur S. de R.L.', 'rtn' => '08019012345678',
            'correo' => 'compras@elsur.hn', 'direccion' => 'Choluteca', 'telefonos' => ['2782-0000'],
        ], $cambios);
    }

    public function test_sin_token_responde_401_y_no_escribe(): void
    {
        $this->getJson('/api/clientes')->assertStatus(401);
        $this->postJson('/api/clientes', $this->natural())->assertStatus(401);
        $this->assertSame(0, Cliente::withTrashed()->count());
    }

    public function test_crea_cliente_natural_con_su_persona_y_auditoria(): void
    {
        Sanctum::actingAs($this->a);

        $this->postJson('/api/clientes', $this->natural(['created_by' => $this->b->id]))
            ->assertCreated()
            ->assertJsonPath('data.tipo', 'natural')
            ->assertJsonPath('data.nombre', 'Ana López')
            ->assertJsonPath('data.documento', '0801199912345')
            ->assertJsonPath('data.empresa', null)
            ->assertJsonPath('data.created_by', $this->a->id);

        $persona = Persona::where('dni', '0801199912345')->firstOrFail();
        $this->assertSame($this->a->id, $persona->created_by);
        $this->assertTrue($persona->cliente()->exists());
    }

    public function test_crea_cliente_juridico_con_su_empresa(): void
    {
        Sanctum::actingAs($this->a);

        $this->postJson('/api/clientes', $this->juridico())
            ->assertCreated()
            ->assertJsonPath('data.tipo', 'juridico')
            ->assertJsonPath('data.persona', null)
            ->assertJsonPath('data.empresa.rtn', '08019012345678');

        $this->assertSame($this->a->id, Empresa::firstOrFail()->created_by);
    }

    public function test_validaciones_segun_tipo(): void
    {
        Sanctum::actingAs($this->a);

        $this->postJson('/api/clientes', [])->assertStatus(422)->assertJsonValidationErrors('tipo');
        $this->postJson('/api/clientes', ['tipo' => 'natural'])
            ->assertStatus(422)->assertJsonValidationErrors(['dni', 'primer_nombre', 'primer_apellido', 'telefonos']);
        $this->postJson('/api/clientes', ['tipo' => 'juridico'])
            ->assertStatus(422)->assertJsonValidationErrors(['razon_social', 'rtn', 'telefonos']);
        $this->postJson('/api/clientes', $this->natural(['dni' => '0801-1999-12345', 'sexo' => 'X', 'correo' => 'no-es-correo']))
            ->assertStatus(422)->assertJsonValidationErrors(['dni', 'sexo', 'correo']);
    }

    public function test_dni_y_rtn_unicos_y_se_ignoran_al_editar_el_mismo(): void
    {
        Sanctum::actingAs($this->a);
        $id = $this->postJson('/api/clientes', $this->natural())->json('data.id');

        $this->postJson('/api/clientes', $this->natural(['correo' => 'otra@example.com']))
            ->assertStatus(422)->assertJsonValidationErrors('dni');

        $this->putJson("/api/clientes/{$id}", $this->natural(['segundo_nombre' => '  María ', 'segundo_apellido' => 'Cruz']))
            ->assertOk()->assertJsonPath('data.nombre', 'Ana María López Cruz')
            ->assertJsonPath('data.persona.fecha_nacimiento', '1990-01-01');

        // Fecha de nacimiento obligatoria y mayor de edad; segundo nombre solo letras.
        $this->putJson("/api/clientes/{$id}", $this->natural(['fecha_nacimiento' => now()->subYears(17)->toDateString(), 'segundo_nombre' => 'M4ría']))
            ->assertUnprocessable()->assertJsonValidationErrors(['fecha_nacimiento' => 'mayor de 18', 'segundo_nombre']);
        $this->putJson("/api/clientes/{$id}", $this->natural(['fecha_nacimiento' => null]))
            ->assertUnprocessable()->assertJsonValidationErrors('fecha_nacimiento');

        $this->postJson('/api/clientes', $this->juridico())->assertCreated();
        $this->postJson('/api/clientes', $this->juridico(['razon_social' => 'Otra']))
            ->assertStatus(422)->assertJsonValidationErrors('rtn');
    }

    public function test_el_tipo_no_cambia_al_editar(): void
    {
        Sanctum::actingAs($this->a);
        $id = $this->postJson('/api/clientes', $this->natural())->json('data.id');

        // Aunque envíe tipo=juridico, se valida y guarda como natural.
        $this->putJson("/api/clientes/{$id}", $this->natural(['tipo' => 'juridico', 'primer_apellido' => 'Pérez']))
            ->assertOk()
            ->assertJsonPath('data.tipo', 'natural')
            ->assertJsonPath('data.persona.primer_apellido', 'Pérez');
    }

    public function test_ciclo_completo_con_auditoria_a_b(): void
    {
        Sanctum::actingAs($this->a);
        $id = $this->postJson('/api/clientes', $this->natural())->json('data.id');

        Sanctum::actingAs($this->b);
        $this->putJson("/api/clientes/{$id}", $this->natural(['correo' => null]))
            ->assertOk()
            ->assertJsonPath('data.updated_by', $this->b->id)
            ->assertJsonPath('data.persona.correo', null);
        $this->assertSame($this->b->id, Persona::where('dni', '0801199912345')->value('updated_by'));

        Sanctum::actingAs($this->a);
        $this->deleteJson("/api/clientes/{$id}")->assertNoContent();

        $borrado = Cliente::withTrashed()->findOrFail($id);
        $this->assertSame([$this->a->id, $this->b->id, $this->a->id], [$borrado->created_by, $borrado->updated_by, $borrado->deleted_by]);
        $this->assertNotNull(Persona::find($borrado->persona_id), 'La persona se conserva.');

        $this->getJson("/api/clientes/{$id}")->assertNotFound();
        $this->putJson("/api/clientes/{$id}", $this->natural())->assertNotFound();
        $this->getJson('/api/clientes?ver=eliminados')->assertJsonPath('meta.total', 1);

        Sanctum::actingAs($this->b);
        $this->postJson("/api/clientes/{$id}/restaurar")
            ->assertOk()
            ->assertJsonPath('data.deleted_by', null)
            ->assertJsonPath('data.updated_by', $this->b->id);
    }

    public function test_listado_busca_filtra_por_tipo_y_pagina(): void
    {
        Sanctum::actingAs($this->a);
        foreach (range(1, 11) as $i) {
            $this->postJson('/api/clientes', $this->natural([
                'dni' => sprintf('08011999%05d', $i), 'primer_nombre' => 'Persona', 'correo' => "p{$i}@example.com",
                'telefonos' => [sprintf('9999-%04d', $i)], // cada persona con su propio número
            ]))->assertCreated();
        }
        $this->postJson('/api/clientes', $this->juridico())->assertCreated();

        $pagina = $this->getJson('/api/clientes?tipo=natural&per_page=10')
            ->assertOk()
            ->assertJsonPath('meta.total', 11)
            ->assertJsonCount(10, 'data');
        $this->assertStringContainsString('tipo=natural', $pagina->json('links.next'));

        $this->getJson('/api/clientes?tipo=juridico')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/clientes?q=constructora')->assertJsonPath('data.0.tipo', 'juridico');
        $this->getJson('/api/clientes?q=08019012345678')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/clientes?q=p1 lópez')->assertJsonPath('meta.total', 3); // p1@, p10@, p11@
        $this->getJson('/api/clientes?q=p5@example')->assertJsonPath('data.0.persona.correo', 'p5@example.com');
        $this->getJson('/api/clientes?q=constructora&tipo=natural')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/clientes?tipo=otro')->assertStatus(422);
    }

    public function test_no_restaura_si_su_persona_esta_eliminada(): void
    {
        Sanctum::actingAs($this->a);
        $id = $this->postJson('/api/clientes', $this->natural())->json('data.id');
        $this->deleteJson("/api/clientes/{$id}")->assertNoContent();
        Persona::where('dni', '0801199912345')->firstOrFail()->delete();

        $this->postJson("/api/clientes/{$id}/restaurar")
            ->assertStatus(422)->assertJsonValidationErrors('cliente');
    }

    public function test_nombres_sin_numeros_y_telefonos_de_8_digitos(): void
    {
        Sanctum::actingAs($this->a);

        $this->postJson('/api/clientes', $this->natural(['primer_nombre' => 'Ana2', 'primer_apellido' => '123', 'fecha_nacimiento' => '1990-01-01']))
            ->assertStatus(422)->assertJsonValidationErrors(['primer_nombre', 'primer_apellido']);
        foreach (['999911112', '9999-111', '1234567890123', '+1 9999-1111'] as $telefono) {
            $this->postJson('/api/clientes', $this->natural(['telefonos' => [$telefono]]))
                ->assertStatus(422)->assertJsonValidationErrors('telefonos.0');
        }
        $this->postJson('/api/clientes', $this->natural(['telefonos' => ['', ' ']]))
            ->assertStatus(422)->assertJsonValidationErrors('telefonos');
        // El mismo número escrito de dos formas está repetido.
        $this->postJson('/api/clientes', $this->natural(['telefonos' => ['9999-1111', '+504 99991111']]))
            ->assertStatus(422)->assertJsonValidationErrors('telefonos.1');

        $this->postJson('/api/clientes', $this->natural(['primer_nombre' => 'María José', 'primer_apellido' => "Núñez-O'Connor", 'fecha_nacimiento' => '1990-01-01', 'telefonos' => ['50499991111']]))
            ->assertCreated()->assertJsonPath('data.telefonos', ['9999-1111']);
    }

    public function test_un_empleado_puede_ser_cliente_si_se_confirma_su_dni(): void
    {
        Sanctum::actingAs($this->a);
        $persona = $this->b->empleado->persona;
        $datos = $this->natural(['dni' => $persona->dni, 'nombre' => 'Otro', 'telefonos' => ['9876-5432']]);

        $this->postJson('/api/clientes', $datos)->assertUnprocessable()
            ->assertJsonValidationErrors(['dni', 'confirmar_dni']);

        $this->postJson('/api/clientes', $datos + ['confirmar_dni' => $persona->dni])->assertCreated()
            ->assertJsonPath('data.persona.id', $persona->id);

        $this->assertSame(1, Persona::where('dni', $persona->dni)->count());
        $this->assertNotSame('Otro', $persona->fresh()->nombre); // sus datos no cambian
        $this->assertSame(['9876-5432'], $persona->telefonos()->pluck('numero')->all());

        // Ya es cliente: no se puede registrar otra vez.
        $this->postJson('/api/clientes', $datos + ['confirmar_dni' => $persona->dni])->assertUnprocessable()
            ->assertJsonValidationErrors('dni');
    }

    public function test_un_proveedor_puede_ser_cliente_juridico_si_se_confirma_su_rtn(): void
    {
        Auth::setUser($this->a); // la categoría queda auditada a su nombre
        $pintura = Categoria::create(['nombre' => 'Pintura']);
        Auth::forgetGuards();
        Sanctum::actingAs($this->a);
        $this->postJson('/api/proveedores', [
            'razon_social' => 'Ferretera del Sur', 'rtn' => '08019012345678', 'telefonos' => ['2782-1111'], 'categorias' => [$pintura->id],
        ])->assertCreated();

        $this->postJson('/api/clientes', $this->juridico())->assertUnprocessable()
            ->assertJsonValidationErrors(['rtn' => 'Ferretera del Sur', 'confirmar_rtn']);

        $this->postJson('/api/clientes', $this->juridico(['confirmar_rtn' => '08019012345678']))->assertCreated();
        $this->assertSame(1, Empresa::count());
        $this->assertSame('Ferretera del Sur', Empresa::first()->razon_social);
        $this->assertEqualsCanonicalizing(['2782-1111', '2782-0000'], Empresa::first()->telefonos()->pluck('numero')->all());
    }
}
