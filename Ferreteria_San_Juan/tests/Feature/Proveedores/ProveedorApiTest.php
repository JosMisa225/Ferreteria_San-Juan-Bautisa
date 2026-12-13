<?php

namespace Tests\Feature\Proveedores;

use App\Models\CargoContacto;
use App\Models\ContactoEmpresa;
use App\Models\Empresa;
use App\Models\Persona;
use App\Models\Proveedor;
use App\Models\Telefono;
use App\Models\User;
use App\Services\ClienteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProveedorApiTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    private CargoContacto $agente;

    private CargoContacto $gerente;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = $this->crearUsuario();
        $this->comoActor(function () {
            $this->agente = CargoContacto::create(['nombre' => 'Agente de ventas']);
            $this->gerente = CargoContacto::create(['nombre' => 'Gerente']);
        });
        Sanctum::actingAs($this->usuario);
    }

    private function comoActor(callable $accion): mixed
    {
        try {
            Auth::setUser($this->usuario);

            return $accion();
        } finally {
            Auth::forgetGuards();
            Sanctum::actingAs($this->usuario); // las peticiones siguientes siguen con token
        }
    }

    /** @return array<string, mixed> */
    private function datos(array $cambios = []): array
    {
        return array_merge([
            'razon_social' => 'Distribuidora Truper Honduras',
            'rtn' => '08019015555501',
            'correo' => 'ventas@truper.example',
            'direccion' => 'San Pedro Sula',
            'telefonos' => ['2552-0000', ' 9999-1111 ', ''],
        ], $cambios);
    }

    private function crear(array $cambios = []): array
    {
        return $this->postJson('/api/proveedores', $this->datos($cambios))->assertCreated()->json('data');
    }

    public function test_requiere_token(): void
    {
        Auth::forgetGuards(); // olvida el usuario que setUp autenticó

        $this->getJson('/api/proveedores')->assertUnauthorized();
        $this->postJson('/api/proveedores', [])->assertUnauthorized();
    }

    public function test_crea_empresa_proveedor_y_telefonos_con_auditoria(): void
    {
        $data = $this->crear(['created_by' => 999]);

        $this->assertSame('Distribuidora Truper Honduras', $data['empresa']['razon_social']);
        $this->assertSame(['2552-0000', '9999-1111'], $data['telefonos']);
        $this->assertFalse($data['es_cliente']);
        $this->assertSame($this->usuario->id, $data['created_by']);
        $this->assertSame(2, Telefono::where('empresa_id', $data['empresa']['id'])->where('created_by', $this->usuario->id)->count());
    }

    public function test_validaciones(): void
    {
        $this->postJson('/api/proveedores', $this->datos([
            'razon_social' => '', 'rtn' => '0801-1990', 'correo' => 'no-es-correo',
            'telefonos' => ['abc', '2552-0000', '2552-0000'],
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'razon_social', 'rtn', 'correo', 'telefonos.0', 'telefonos.1',
        ]);
    }

    public function test_reutiliza_la_empresa_de_un_cliente_juridico(): void
    {
        $cliente = $this->comoActor(fn () => app(ClienteService::class)->crear([
            'tipo' => 'juridico', 'razon_social' => 'Constructora El Sur', 'rtn' => '06019012345601',
        ]));

        $cambios = ['rtn' => '06019012345601', 'razon_social' => 'Otro nombre', 'telefonos' => []];
        $this->postJson('/api/proveedores', $this->datos(['telefonos' => ['2552-0000']] + $cambios))->assertUnprocessable()
            ->assertJsonValidationErrors(['rtn' => '«Constructora El Sur»', 'confirmar_rtn']);
        // Confirmada, sin teléfonos: la empresa tampoco tiene ninguno.
        $this->postJson('/api/proveedores', $this->datos($cambios + ['confirmar_rtn' => '06019012345601']))
            ->assertUnprocessable()->assertJsonValidationErrors('telefonos');

        $data = $this->crear(['confirmar_rtn' => '06019012345601', 'telefonos' => ['2552-0000']] + $cambios);

        $this->assertSame($cliente->empresa_id, $data['empresa']['id']);
        $this->assertTrue($data['es_cliente']);
        $this->assertSame(1, Empresa::count());
        $this->assertSame('Constructora El Sur', $cliente->empresa->fresh()->razon_social); // sus datos no cambian
        $this->assertSame(['2552-0000'], $data['telefonos']);

        // La misma empresa no puede ser proveedor dos veces.
        $this->postJson('/api/proveedores', $this->datos(['rtn' => '06019012345601']))
            ->assertUnprocessable()->assertJsonValidationErrors('rtn');
    }

    public function test_actualiza_y_sincroniza_telefonos(): void
    {
        $id = $this->crear()['id'];
        $editor = $this->crearUsuario();
        Sanctum::actingAs($editor);

        $data = $this->putJson("/api/proveedores/{$id}", $this->datos([
            'correo' => null, 'telefonos' => ['9999-1111', '3333-4444'],
        ]))->assertOk()->json('data');

        $this->assertNull($data['empresa']['correo']);
        $this->assertSame(['9999-1111', '3333-4444'], $data['telefonos']);
        $this->assertSame($editor->id, $data['updated_by']);
        $this->assertSame($editor->id, Telefono::onlyTrashed()->where('numero', '2552-0000')->value('deleted_by'));

        // El RTN no puede ser el de otra empresa.
        $this->crear(['rtn' => '08019015555502', 'razon_social' => 'Otra']);
        $this->putJson("/api/proveedores/{$id}", $this->datos(['rtn' => '08019015555502']))
            ->assertUnprocessable()->assertJsonValidationErrors('rtn');
    }

    public function test_contactos_nuevos_reutilizados_y_quitados(): void
    {
        $id = $this->crear()['id'];

        $contacto = $this->postJson("/api/proveedores/{$id}/contactos", [
            'nombre' => 'Pedro', 'apellido' => 'Álvarez', 'cargo_contacto_id' => $this->agente->id,
            'telefono' => '9876-5432', 'correo' => 'pedro@truper.example',
        ])->assertCreated()->json('data');
        $this->assertSame('Pedro Álvarez', $contacto['persona']['nombre']);
        $this->assertSame(['9876-5432'], $contacto['persona']['telefonos']);
        $this->assertNull($contacto['persona']['dni']);

        // Con el DNI de una persona registrada se reutiliza (sin nombre).
        $persona = $this->comoActor(fn () => Persona::create(['dni' => '0601199500101', 'nombre' => 'María', 'apellido' => 'Rodríguez']));
        $this->postJson("/api/proveedores/{$id}/contactos", ['dni' => '0601199500101', 'cargo_contacto_id' => $this->gerente->id])
            ->assertUnprocessable()->assertJsonValidationErrors('telefono'); // no tiene cómo contactarle
        $this->postJson("/api/proveedores/{$id}/contactos", ['dni' => '0601199500101', 'correo' => 'maria@truper.example', 'cargo_contacto_id' => $this->gerente->id])
            ->assertCreated()->assertJsonPath('data.persona.correo', 'maria@truper.example')->assertJsonPath('data.persona.id', $persona->id);
        $this->postJson("/api/proveedores/{$id}/contactos", ['dni' => '0601199500101', 'cargo_contacto_id' => $this->gerente->id])
            ->assertUnprocessable()->assertJsonValidationErrors('dni');
        $this->postJson("/api/proveedores/{$id}/contactos", ['dni' => '0801000000000', 'cargo_contacto_id' => $this->gerente->id])
            ->assertUnprocessable()->assertJsonValidationErrors('nombre');

        $this->getJson("/api/proveedores/{$id}")->assertJsonCount(2, 'data.contactos');

        // Quitar y volver a agregar reactiva el mismo registro (unique empresa + persona).
        $contactoId = $this->getJson("/api/proveedores/{$id}")->json('data.contactos.1.id');
        $this->deleteJson("/api/proveedores/{$id}/contactos/{$contactoId}")->assertNoContent();
        $this->assertSame(1, Persona::where('dni', '0601199500101')->count()); // la persona se conserva
        $this->postJson("/api/proveedores/{$id}/contactos", ['dni' => '0601199500101', 'cargo_contacto_id' => $this->agente->id])
            ->assertCreated()->assertJsonPath('data.id', $contactoId)->assertJsonPath('data.cargo.nombre', 'Agente de ventas');
        $this->assertSame(2, ContactoEmpresa::withTrashed()->count());

        // Un contacto de otro proveedor no se puede quitar desde aquí.
        $otro = $this->crear(['rtn' => '08019015555503', 'razon_social' => 'Otro'])['id'];
        $this->deleteJson("/api/proveedores/{$otro}/contactos/{$contactoId}")->assertNotFound();
    }

    public function test_elimina_conserva_empresa_y_restaura(): void
    {
        $data = $this->crear();
        $id = $data['id'];

        $this->deleteJson("/api/proveedores/{$id}")->assertNoContent();
        $this->getJson("/api/proveedores/{$id}")->assertNotFound();
        $this->assertSame($this->usuario->id, Proveedor::withTrashed()->find($id)->deleted_by);
        $this->assertNotNull(Empresa::find($data['empresa']['id']));
        $this->getJson('/api/proveedores?ver=eliminados')->assertJsonPath('meta.total', 1);

        $this->postJson('/api/proveedores', $this->datos())->assertUnprocessable()->assertJsonValidationErrors('rtn');

        $this->postJson("/api/proveedores/{$id}/restaurar")->assertOk()->assertJsonPath('data.deleted_by', null);
    }

    public function test_busca_filtra_y_pagina(): void
    {
        $id = $this->crear()['id'];
        $this->postJson("/api/proveedores/{$id}/contactos", ['nombre' => 'Pedro', 'apellido' => 'Álvarez', 'telefono' => '9876-5432', 'cargo_contacto_id' => $this->agente->id])->assertCreated();
        $this->crear(['rtn' => '08019015555504', 'razon_social' => 'Aceros del Norte', 'telefonos' => ['2440-1234']]);
        $this->comoActor(fn () => app(ClienteService::class)->crear([
            'tipo' => 'juridico', 'razon_social' => 'Bloquera Central', 'rtn' => '08019015555505',
        ]));
        $this->crear(['rtn' => '08019015555505', 'razon_social' => 'Bloquera Central', 'confirmar_rtn' => '08019015555505']);

        $this->getJson('/api/proveedores?q=distribuidora')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/proveedores?q=pedro')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.contactos_count', 1);
        $this->getJson('/api/proveedores?q=2440')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/proveedores?q=08019015555504')->assertJsonPath('data.0.empresa.razon_social', 'Aceros del Norte');
        $this->getJson('/api/proveedores?per_page=10')->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('data.0.empresa.razon_social', 'Aceros del Norte'); // orden alfabético
    }

    public function test_contacto_exige_telefono_o_correo_y_proveedor_un_telefono(): void
    {
        $this->postJson('/api/proveedores', $this->datos(['telefonos' => []]))->assertUnprocessable()->assertJsonValidationErrors('telefonos');

        $id = $this->crear()['id'];
        $contacto = ['nombre' => 'Pedro', 'apellido' => 'Álvarez', 'cargo_contacto_id' => $this->agente->id];
        $url = "/api/proveedores/{$id}/contactos";
        $this->postJson($url, $contacto)->assertUnprocessable()->assertJsonValidationErrors('telefono');
        $this->postJson($url, ['nombre' => 'Pedro 3', 'telefono' => '98765432101'] + $contacto)
            ->assertUnprocessable()->assertJsonValidationErrors(['nombre', 'telefono']);
        $this->postJson($url, $contacto + ['telefono' => '+504 98765432'])->assertCreated()
            ->assertJsonPath('data.persona.telefonos', ['9876-5432']);
        $this->postJson($url, ['nombre' => 'Rosa', 'correo' => 'rosa@truper.example'] + $contacto)->assertCreated();
    }
}
