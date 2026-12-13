<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\EstadoProducto;
use App\Models\MetodoPago;
use App\Models\TipoMovimiento;
use App\Models\UnidadMedida;
use App\Models\User;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CatalogosSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ferreteria.admin' => [
            'usuario' => 'admin', 'email' => 'admin@ferreteria.test', 'password' => 'clave-de-prueba',
            'nombre' => 'Administrador', 'apellido' => 'del Sistema', 'dni' => '0801199900001',
        ]]);
    }

    public function test_carga_los_catalogos_del_diseno_con_auditoria(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@ferreteria.test')->firstOrFail();

        $this->assertSame(5, Categoria::count());
        $this->assertSame(2, EstadoProducto::count());
        $this->assertSame(3, MetodoPago::count());
        $this->assertSame('m³', UnidadMedida::where('nombre', 'Metro cúbico')->value('abreviatura'));
        $this->assertSame('salida', TipoMovimiento::where('nombre', 'Salida por venta')->value('naturaleza'));
        $this->assertSame(5, TipoMovimiento::where('naturaleza', 'entrada')->count());

        // Todos los registros quedan atribuidos al administrador.
        $this->assertSame(0, Categoria::where('created_by', '!=', $admin->id)->count());
        $this->assertFalse(Auth::check(), 'El seeder no debe dejar un actor autenticado.');
    }

    public function test_es_idempotente(): void
    {
        $this->seed();
        $this->seed(CatalogosSeeder::class);

        $this->assertSame(5, Categoria::count());
        $this->assertSame(7, UnidadMedida::count());
        $this->assertSame(8, TipoMovimiento::count());
    }

    public function test_con_catalogos_se_puede_crear_un_producto_por_la_api(): void
    {
        $this->seed();
        $this->actingAs(User::firstOrFail(), 'sanctum');

        $this->postJson('/api/productos', [
            'codigo' => 'FON-001',
            'nombre' => 'Tubo PVC 1/2"',
            'categoria_id' => Categoria::where('nombre', 'Fontanería')->value('id'),
            'unidad_medida_id' => UnidadMedida::where('nombre', 'Unidad')->value('id'),
            'estado_producto_id' => EstadoProducto::where('nombre', 'Activo')->value('id'),
            'precio_venta' => 45,
            'existencia_minima' => 10,
        ])->assertCreated()->assertJsonPath('data.marca', null);
    }
}
