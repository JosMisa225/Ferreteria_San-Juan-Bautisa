<?php

namespace Tests\Feature\Empleados;

use App\Models\Empleado;
use App\Models\User;
use Database\Seeders\EmpleadosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class EmpleadosSeederTest extends TestCase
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

    public function test_crea_6_empleados_sin_cuenta(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@ferreteria.test')->firstOrFail();

        $this->assertSame(7, Empleado::count()); // administrador + 6 de prueba
        $this->assertSame(1, User::count()); // ninguna cuenta nueva
        $this->assertSame(6, Empleado::doesntHave('usuario')->count());
        $this->assertSame(
            ['Bodeguero', 'Cajero', 'Conductor', 'Conductor', 'Repartidor', 'Vendedor'],
            Empleado::doesntHave('usuario')->with('cargo')->get()->pluck('cargo.nombre')->sort()->values()->all(),
        );
        $this->assertSame(0, Empleado::doesntHave('usuario')->where('created_by', '!=', $admin->id)->count());
        $this->assertFalse(Auth::check());
    }

    public function test_no_duplica_al_repetirse(): void
    {
        $this->seed();

        $this->seed(EmpleadosSeeder::class);

        $this->assertSame(7, Empleado::count());
    }
}
