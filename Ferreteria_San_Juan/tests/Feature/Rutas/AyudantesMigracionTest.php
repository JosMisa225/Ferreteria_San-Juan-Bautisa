<?php

namespace Tests\Feature\Rutas;

use App\Models\Cargo;
use App\Models\Empleado;
use App\Models\EstadoRuta;
use App\Models\RolRuta;
use App\Models\TipoVehiculo;
use App\Services\VehiculoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Una base con el cargo y el papel «Repartidor» queda solo con ayudantes. */
class AyudantesMigracionTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_repartidores_pasan_a_ayudantes_y_el_cargo_desaparece(): void
    {
        $empleado = $this->crearUsuario()->empleado;
        $admin = $this->administrador();
        $this->comoActor($admin, function () use ($empleado) {
            $empleado->update(['cargo_id' => Cargo::firstOrCreate(['nombre' => 'Repartidor'])->id]);
            RolRuta::firstOrCreate(['nombre' => 'Repartidor']);
        });
        $papelViejo = RolRuta::where('nombre', 'Repartidor')->value('id');
        $rutaId = DB::table('rutas')->insertGetId([
            'codigo' => 'RUT-999999', 'vehiculo_id' => $this->vehiculo(), 'estado_ruta_id' => $this->estadoRuta(),
            'fecha' => today(), 'created_by' => $admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('ruta_empleados')->insert([
            'ruta_id' => $rutaId, 'empleado_id' => $empleado->id, 'rol_ruta_id' => $papelViejo,
            'created_by' => $admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $migracion = require database_path('migrations/2026_12_14_100002_ayudantes_en_lugar_de_repartidores.php');
        $migracion->up();
        $migracion->up(); // se puede repetir

        $this->assertSame('Ayudante', Empleado::find($empleado->id)->cargo->nombre);
        $this->assertFalse(Cargo::withTrashed()->where('nombre', 'Repartidor')->exists());
        $this->assertFalse(RolRuta::withTrashed()->where('nombre', 'Repartidor')->exists());
        $this->assertSame('Ayudante', RolRuta::find(DB::table('ruta_empleados')->where('ruta_id', $rutaId)->value('rol_ruta_id'))->nombre);
    }

    private function comoActor($actor, callable $accion): mixed
    {
        try {
            Auth::setUser($actor);

            return $accion();
        } finally {
            Auth::forgetGuards();
        }
    }

    private function vehiculo(): int
    {
        return $this->comoActor($this->administrador(), fn () => app(VehiculoService::class)->crear([
            'tipo_vehiculo_id' => TipoVehiculo::firstOrCreate(['nombre' => 'Camión'])->id,
            'marca' => 'Isuzu', 'modelo' => 'NPR', 'placa' => 'HAZ9999',
        ])->id);
    }

    private function estadoRuta(): int
    {
        return $this->comoActor($this->administrador(), fn () => EstadoRuta::firstOrCreate(['nombre' => 'Finalizada'])->id);
    }
}
