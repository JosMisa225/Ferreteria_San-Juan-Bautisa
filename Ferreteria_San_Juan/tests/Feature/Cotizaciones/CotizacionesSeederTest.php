<?php

namespace Tests\Feature\Cotizaciones;

use App\Models\Cotizacion;
use App\Models\DetalleCotizacion;
use App\Models\User;
use Database\Seeders\CotizacionesSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OperacionesPruebaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class CotizacionesSeederTest extends TestCase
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

    public function test_crea_10_cotizaciones_con_lineas_estados_y_auditoria(): void
    {
        $this->seed([DatabaseSeeder::class, OperacionesPruebaSeeder::class]); // las operaciones van aparte
        $admin = User::where('email', 'admin@ferreteria.test')->firstOrFail();

        $this->assertSame(10, Cotizacion::count());
        $this->assertSame(10, Cotizacion::distinct()->count('cliente_id'));
        $this->assertSame(28, DetalleCotizacion::count());
        $this->assertSame(5, Cotizacion::whereHas('estado', fn ($q) => $q->where('nombre', 'Pendiente'))->count());
        $this->assertSame(0, Cotizacion::where('created_by', '!=', $admin->id)->count());
        $this->assertSame(0, DetalleCotizacion::where('created_by', '!=', $admin->id)->count());
        $this->assertSame($admin->empleado_id, Cotizacion::value('empleado_id'));
        $this->assertSame('COT-000010', Cotizacion::max('codigo'));
        $this->assertFalse(Auth::check());
    }

    public function test_es_idempotente_incluso_con_cotizaciones_en_la_papelera(): void
    {
        $this->seed([DatabaseSeeder::class, OperacionesPruebaSeeder::class]); // las operaciones van aparte
        Auth::setUser(User::firstOrFail());
        Cotizacion::firstOrFail()->delete();
        Auth::forgetGuards();

        $this->seed(CotizacionesSeeder::class);

        $this->assertSame(10, Cotizacion::withTrashed()->count());
        $this->assertSame(9, Cotizacion::count());
    }
}
