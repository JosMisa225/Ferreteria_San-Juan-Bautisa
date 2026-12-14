<?php

namespace Tests\Feature\Proveedores;

use App\Models\Categoria;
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

    private Categoria $construccion;

    private Categoria $pintura;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usuario = $this->crearUsuario();
        $this->comoActor(function () {
            $this->construccion = Categoria::create(['nombre' => 'Construcción']);
            $this->pintura = Categoria::create(['nombre' => 'Pintura']);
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
            'contactos' => ['Pedro Álvarez'],
            'categorias' => [$this->construccion->id],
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
            'telefonos' => ['abc', '2552-0000', '2552-0000'], 'contactos' => [str_repeat('a', 101)], 'categorias' => [],
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'razon_social', 'rtn', 'correo', 'telefonos.0', 'telefonos.1', 'contactos.0', 'categorias',
        ]);
        $this->postJson('/api/proveedores', $this->datos(['categorias' => [999, $this->pintura->id, $this->pintura->id]]))
            ->assertUnprocessable()->assertJsonValidationErrors(['categorias.0', 'categorias.1']);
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
        $this->crear(['rtn' => '08019015555502', 'razon_social' => 'Otra', 'telefonos' => ['2552-7777']]);
        $this->putJson("/api/proveedores/{$id}", $this->datos(['rtn' => '08019015555502']))
            ->assertUnprocessable()->assertJsonValidationErrors('rtn');
    }

    public function test_categorias_que_surte_y_contacto_de_cada_telefono(): void
    {
        $data = $this->crear(['categorias' => [$this->pintura->id, $this->construccion->id]]);
        $this->assertSame(['numero' => '2552-0000', 'contacto' => 'Pedro Álvarez'], $data['contactos'][0]);
        $this->assertSame(['numero' => '9999-1111', 'contacto' => null], $data['contactos'][1]);
        $this->assertSame(['Construcción', 'Pintura'], array_column($data['categorias'], 'nombre')); // en orden alfabético

        // Editar reemplaza la lista (sync) y marca al proveedor como editado.
        $editor = $this->crearUsuario();
        Sanctum::actingAs($editor);
        $data = $this->putJson("/api/proveedores/{$data['id']}", $this->datos(['categorias' => [$this->pintura->id], 'contactos' => [null, 'Lucía Paz']]))
            ->assertOk()->json('data');
        $this->assertSame(['Pintura'], array_column($data['categorias'], 'nombre'));
        $this->assertNull($data['contactos'][0]['contacto']);
        $this->assertSame('Lucía Paz', $data['contactos'][1]['contacto']);
        $this->assertSame($editor->id, $data['updated_by']);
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
        $this->crear();
        $this->crear(['rtn' => '08019015555504', 'razon_social' => 'Aceros del Norte', 'telefonos' => ['2440-1234'], 'contactos' => [],
            'correo' => null, 'categorias' => [$this->pintura->id]]);
        $this->comoActor(fn () => app(ClienteService::class)->crear([
            'tipo' => 'juridico', 'razon_social' => 'Bloquera Central', 'rtn' => '08019015555505',
        ]));
        $this->crear(['rtn' => '08019015555505', 'razon_social' => 'Bloquera Central', 'confirmar_rtn' => '08019015555505', 'contactos' => [], 'telefonos' => ['2552-8888']]);

        $this->getJson('/api/proveedores?q=distribuidora')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/proveedores?q=pedro')->assertJsonPath('meta.total', 1); // contacto de un teléfono
        $this->getJson('/api/proveedores?categoria_id='.$this->pintura->id)->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.categorias.0.nombre', 'Pintura');
        $this->getJson('/api/proveedores?categoria_id='.$this->construccion->id)->assertJsonPath('meta.total', 2);
        $this->getJson('/api/proveedores?q=2440')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/proveedores?q=08019015555504')->assertJsonPath('data.0.empresa.razon_social', 'Aceros del Norte');
        $this->getJson('/api/proveedores?per_page=10')->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('data.0.empresa.razon_social', 'Aceros del Norte'); // orden alfabético
    }

    public function test_exige_un_telefono_y_un_correo_que_no_sea_de_otro(): void
    {
        $this->postJson('/api/proveedores', $this->datos(['telefonos' => []]))->assertUnprocessable()->assertJsonValidationErrors('telefonos');

        // El correo de una persona registrada (p. ej. un empleado) no puede ser el de un proveedor.
        $this->comoActor(fn () => Persona::create(['dni' => '0601199500101', 'primer_nombre' => 'Ana', 'primer_apellido' => 'Paz', 'fecha_nacimiento' => '1990-01-01', 'correo' => 'ana@ferreteria.example']));
        $this->postJson('/api/proveedores', $this->datos(['correo' => 'ANA@ferreteria.example']))
            ->assertUnprocessable()->assertJsonValidationErrors(['correo' => 'otra persona']);

        // Ni el de otra empresa; al editar, su propio correo sí se conserva.
        $id = $this->crear()['id'];
        $this->postJson('/api/proveedores', $this->datos(['rtn' => '08019015555509', 'razon_social' => 'Otra']))
            ->assertUnprocessable()->assertJsonValidationErrors(['correo' => 'Distribuidora Truper Honduras']);
        $this->putJson("/api/proveedores/{$id}", $this->datos())->assertOk();
    }

    public function test_no_repite_telefono_ni_nombre_de_otra_empresa_y_avisa_si_ya_es_cliente(): void
    {
        $this->crear(); // Distribuidora Truper Honduras, 2552-0000 y 9999-1111

        // Otra empresa no puede usar su teléfono ni su razón social (sin importar mayúsculas).
        $this->postJson('/api/proveedores', $this->datos([
            'rtn' => '08019015555511', 'razon_social' => '  distribuidora   TRUPER honduras ', 'correo' => null, 'telefonos' => ['9999-1111'],
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'telefonos.0' => 'El teléfono 9999-1111 ya está registrado.',
            'razon_social' => 'La razón social ya está registrada.',
        ]);

        // El RTN de una persona (cliente natural) no sirve para una empresa.
        $this->comoActor(fn () => app(ClienteService::class)->crear([
            'tipo' => 'natural', 'dni' => '0801199912345', 'rtn' => '08011999123456', 'primer_nombre' => 'Luis', 'primer_apellido' => 'Mejía', 'fecha_nacimiento' => '1990-01-01', 'telefonos' => ['9800-0001'],
        ]));
        $this->postJson('/api/proveedores', $this->datos(['rtn' => '08011999123456', 'razon_social' => 'Luis S.A.', 'correo' => null, 'telefonos' => ['2552-0002']]))
            ->assertUnprocessable()->assertJsonValidationErrors(['rtn' => 'Luis Mejía']);

        // Formatos: la razón social y el contacto llevan letras.
        $this->postJson('/api/proveedores', $this->datos(['rtn' => '08019015555512', 'razon_social' => '12345', 'contactos' => ['Pedro 2'], 'correo' => null, 'telefonos' => ['2552-0003']]))
            ->assertUnprocessable()->assertJsonValidationErrors(['razon_social', 'contactos.0']);

        // La misma empresa como cliente y proveedor: se permite, pero con aviso claro.
        $this->comoActor(fn () => app(ClienteService::class)->crear([
            'tipo' => 'juridico', 'razon_social' => 'Bloquera Central', 'rtn' => '08019015555513', 'telefonos' => ['2552-0004'],
        ]));
        $this->postJson('/api/proveedores', $this->datos(['rtn' => '08019015555513', 'razon_social' => 'Bloquera Central', 'correo' => null, 'telefonos' => ['2552-0004']]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['rtn' => 'ya está registrada como CLIENTE', 'confirmar_rtn' => 'cliente y proveedor a la vez']);
        $this->crear(['rtn' => '08019015555513', 'razon_social' => 'Bloquera Central', 'confirmar_rtn' => '08019015555513', 'correo' => null, 'telefonos' => ['2552-0004']]);
    }
}
