<?php

namespace Tests\Feature\Proveedores;

use App\Models\Categoria;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ProveedorWebTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    private Categoria $construccion;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->usuario = $this->crearUsuario();
        try {
            Auth::setUser($this->usuario);
            $this->construccion = Categoria::create(['nombre' => 'Construcción']);
            Categoria::create(['nombre' => 'Pintura']);
        } finally {
            Auth::forgetGuards();
        }
    }

    /** @return array<string, mixed> */
    private function formulario(array $cambios = []): array
    {
        return array_merge([
            'razon_social' => 'Aceros del Norte',
            'rtn' => '08019015555504',
            'correo' => '',
            'direccion' => '',
            'telefonos' => ['2440-1234', '', '', '', ''],
            'contactos' => ['Pedro Álvarez', '', '', '', ''],
            'categorias' => [$this->construccion->id],
        ], $cambios);
    }

    public function test_requiere_sesion(): void
    {
        $this->get('/proveedores')->assertRedirect(route('login'));
        $this->post('/proveedores', [])->assertRedirect(route('login'));
    }

    public function test_crea_edita_y_muestra(): void
    {
        $this->actingAs($this->usuario)->get('/proveedores/create')->assertOk()->assertSee('name="telefonos[]"', false)
            ->assertSee('name="categorias[]"', false)->assertSee('Pintura')->assertDontSee('Los contactos se agregan');

        $this->post('/proveedores', $this->formulario())
            ->assertRedirect(route('proveedores.show', Proveedor::firstOrFail()->id))->assertSessionHas('status');
        $proveedor = Proveedor::firstOrFail();

        $this->get(route('proveedores.edit', $proveedor->id))->assertOk()->assertSee('value="2440-1234"', false)
            ->assertSee('value="'.$this->construccion->id.'" class="size-4 accent-marca"'."\n".'                       checked', false);
        $this->put(route('proveedores.update', $proveedor->id), $this->formulario(['telefonos' => ['2440-1234', '2440-5678', '', '', '']]))
            ->assertRedirect(route('proveedores.show', $proveedor->id));

        $this->get(route('proveedores.show', $proveedor->id))->assertOk()
            ->assertSee('2440-1234')->assertSee('Pedro Álvarez')->assertSee('2440-5678')->assertSee('Qué surte')->assertSee('Construcción');
    }

    public function test_errores_por_campo(): void
    {
        $this->actingAs($this->usuario)->from('/proveedores/create')
            ->post('/proveedores', $this->formulario(['rtn' => '123', 'telefonos' => ['x', '', '', '', ''], 'categorias' => null]))
            ->assertRedirect('/proveedores/create')->assertSessionHasErrors(['rtn', 'telefonos.0', 'categorias']);
    }

    public function test_listado_parcial_y_papelera(): void
    {
        $this->actingAs($this->usuario)->post('/proveedores', $this->formulario());
        $proveedor = Proveedor::firstOrFail();

        $this->get('/proveedores?q=aceros', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('Aceros del Norte')->assertDontSee('<html', false);
        $this->get('/proveedores')->assertSee('Todas las categorías');

        $this->delete(route('proveedores.destroy', $proveedor->id))->assertRedirect(route('proveedores.index'));
        $this->get('/proveedores?ver=eliminados')->assertSee('Restaurar');
        $this->post(route('proveedores.restore', $proveedor->id))->assertRedirect(route('proveedores.show', $proveedor->id));
    }
}
