<?php

namespace Tests\Feature\Vehiculos;

use App\Models\MarcaVehiculo;
use App\Models\ModeloVehiculo;
use App\Models\User;
use App\Models\Vehiculo;
use Database\Seeders\VehiculosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class VehiculosSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_crea_5_vehiculos_auditados_y_no_duplica(): void
    {
        config(['ferreteria.admin' => [
            'usuario' => 'admin', 'email' => 'admin@ferreteria.test', 'password' => 'clave-de-prueba',
            'nombre' => 'Administrador', 'apellido' => 'del Sistema', 'dni' => '0801199900001',
        ]]);
        $this->seed();
        $admin = User::where('email', 'admin@ferreteria.test')->firstOrFail();

        $this->assertSame(5, Vehiculo::count());
        $this->assertSame(9, MarcaVehiculo::count()); // las del catálogo de CatalogosSeeder
        $this->assertSame(14, ModeloVehiculo::count());
        $this->assertSame(3, Vehiculo::with('modelo')->get()->pluck('modelo.tipo_vehiculo_id')->unique()->count());
        $this->assertSame(0, Vehiculo::where('created_by', '!=', $admin->id)->count());
        $this->assertFalse(Auth::check());

        Auth::setUser($admin);
        Vehiculo::firstOrFail()->delete();
        Auth::forgetGuards();
        $this->seed(VehiculosSeeder::class);

        $this->assertSame(5, Vehiculo::withTrashed()->count());
        $this->assertSame(4, Vehiculo::count());
    }
}
