<?php

namespace Tests\Feature\Rutas;

use App\Models\Ruta;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OperacionesPruebaSeeder;
use Database\Seeders\RutasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class RutasSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_crea_5_rutas_auditadas_y_no_duplica(): void
    {
        config(['ferreteria.admin' => [
            'usuario' => 'admin', 'email' => 'admin@ferreteria.test', 'password' => 'clave-de-prueba',
            'nombre' => 'Administrador', 'apellido' => 'del Sistema', 'dni' => '0801199900001',
        ]]);
        $this->seed([DatabaseSeeder::class, OperacionesPruebaSeeder::class]); // las operaciones van aparte
        $admin = User::where('email', 'admin@ferreteria.test')->firstOrFail();

        $this->assertSame(6, Ruta::count()); // 5 + la ruta de hoy de PedidosSeeder
        // Una por estado: PedidosSeeder les asigna pedidos y las lleva a su estado final.
        $this->assertEqualsCanonicalizing(
            ['Programada', 'En curso', 'Finalizada', 'Cancelada'],
            Ruta::with('estado')->get()->pluck('estado.nombre')->unique()->values()->all(),
        );
        foreach (Ruta::with('estado', 'entregas')->get() as $ruta) {
            if (! $ruta->tieneEstado('Programada', 'Cancelada')) {
                $this->assertNotEmpty($ruta->entregas, $ruta->codigo); // ninguna sale sin pedidos
            }
        }
        $this->assertSame(0, Ruta::where('created_by', '!=', $admin->id)->count());
        foreach (Ruta::with('personal.rol')->get() as $ruta) {
            $this->assertNotNull($ruta->conductor());
        }
        $this->assertFalse(Auth::check());

        $this->seed(RutasSeeder::class);
        $this->assertSame(6, Ruta::withTrashed()->count());
    }
}
