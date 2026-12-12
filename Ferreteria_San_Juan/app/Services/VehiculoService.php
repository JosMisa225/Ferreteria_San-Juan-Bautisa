<?php

namespace App\Services;

use App\Models\MarcaVehiculo;
use App\Models\ModelBase;
use App\Models\ModeloVehiculo;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de vehículos (SSR y API), junto con su marca y su modelo.
 * Vehiculo → ModeloVehiculo → MarcaVehiculo (cada uno exactamente 1).
 */
class VehiculoService
{
    public const RELACIONES = ['tipo', 'modelo.marca'];

    /**
     * @param  array{tipo_vehiculo_id:int,marca:string,modelo:string,placa:string,anio?:int|null,color?:string|null}  $datos
     */
    public function crear(array $datos): Vehiculo
    {
        return DB::transaction(fn () => Vehiculo::create($this->campos($datos))->load(self::RELACIONES));
    }

    /**
     * Reemplazo completo: el año y el color omitidos quedan vacíos.
     *
     * @param  array{tipo_vehiculo_id:int,marca:string,modelo:string,placa:string,anio?:int|null,color?:string|null}  $datos
     */
    public function actualizar(int $id, array $datos): Vehiculo
    {
        return DB::transaction(function () use ($id, $datos) {
            $vehiculo = Vehiculo::lockForUpdate()->findOrFail($id);
            $vehiculo->update($this->campos($datos));

            return $vehiculo->load(self::RELACIONES);
        });
    }

    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $vehiculo = Vehiculo::lockForUpdate()->findOrFail($id);
            if ($vehiculo->rutas()->abiertas()->exists()) {
                throw ValidationException::withMessages([
                    'vehiculo' => 'No se puede eliminar: tiene rutas programadas o en curso.',
                ]);
            }
            if ($vehiculo->delete() === false) {
                throw new \RuntimeException('No se pudo eliminar el vehículo.');
            }
        });
    }

    /** Restaura desde la papelera si su tipo, modelo y marca siguen activos. */
    public function restaurar(int $id): Vehiculo
    {
        return DB::transaction(function () use ($id) {
            $vehiculo = Vehiculo::onlyTrashed()->lockForUpdate()->findOrFail($id);

            $activo = TipoVehiculo::whereKey($vehiculo->tipo_vehiculo_id)->exists()
                && ModeloVehiculo::whereKey($vehiculo->modelo_vehiculo_id)
                    ->whereHas('marca', fn ($m) => $m->whereNull('deleted_at'))->exists();
            if (! $activo) {
                throw ValidationException::withMessages([
                    'vehiculo' => 'No se puede restaurar: su tipo, modelo o marca está en la papelera.',
                ]);
            }
            if ($vehiculo->restore() === false) {
                throw new \RuntimeException('No se pudo restaurar el vehículo.');
            }

            return $vehiculo->load(self::RELACIONES);
        });
    }

    /** @return array<string, mixed> */
    private function campos(array $datos): array
    {
        $marca = $this->obtenerOCrear(MarcaVehiculo::query(), ['nombre' => $datos['marca']]);
        $modelo = $this->obtenerOCrear(
            ModeloVehiculo::where('marca_vehiculo_id', $marca->id),
            ['marca_vehiculo_id' => $marca->id, 'nombre' => $datos['modelo']],
        );

        return [
            'tipo_vehiculo_id' => $datos['tipo_vehiculo_id'],
            'modelo_vehiculo_id' => $modelo->id,
            'placa' => $datos['placa'],
            'anio' => $datos['anio'] ?? null,
            'color' => $datos['color'] ?? null,
        ];
    }

    /**
     * Busca por nombre sin distinguir mayúsculas («toyota» = «Toyota»). Si está en
     * la papelera lo restaura, porque el nombre es único también ahí.
     *
     * @param  array<string, mixed>  $atributos
     */
    private function obtenerOCrear(Builder $consulta, array $atributos): ModelBase
    {
        $registro = (clone $consulta)->withTrashed()
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($atributos['nombre'])])
            ->lockForUpdate()->first();

        if ($registro === null) {
            return $consulta->create($atributos);
        }
        if ($registro->trashed() && $registro->restore() === false) {
            throw new \RuntimeException('No se pudo restaurar '.$registro->nombre.'.');
        }

        return $registro;
    }
}
