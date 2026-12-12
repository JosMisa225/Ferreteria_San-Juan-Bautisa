<?php

namespace Tests\Feature\Rutas;

use App\Models\Ruta;
use App\Models\User;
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
        $this->seed();
        $admin = User::where('email', 'admin@ferreteria.test')->firstOrFail();

        $this->assertSame(6, Ruta::count()); // 5 + la ruta de hoy de PedidosSeeder
        $this->assertSame(4, Ruta::distinct()->count('estado_ruta_id'));
        $this->assertSame(0, Ruta::where('created_by', '!=', $admin->id)->count());
        foreach (Ruta::with('personal.rol')->get() as $ruta) {
            $this->assertNotNull($ruta->conductor());
        }
        $this->assertFalse(Auth::check());

        $this->seed(RutasSeeder::class);
        $this->assertSame(6, Ruta::withTrashed()->count());
    }
}
