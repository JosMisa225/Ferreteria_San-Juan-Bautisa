<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\EstadoCotizacion;
use App\Models\Producto;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de cotizaciones (SSR y API). Encabezado y líneas se guardan
 * en una sola transacción; ModelBase completa la auditoría de ambos.
 */
class CotizacionService
{
    private const RELACIONES = ['cliente.persona', 'cliente.empresa', 'empleado.persona', 'estado', 'detalles.producto'];

    /**
     * @param  array<string, mixed>  $datos  datos validados
     */
    public function crear(array $datos): Cotizacion
    {
        return DB::transaction(function () use ($datos) {
            $cotizacion = Cotizacion::create(Arr::only($datos, ['cliente_id', 'fecha', 'fecha_vencimiento', 'observacion']) + [
                'codigo' => $this->siguienteCodigo(),
                // El empleado es quien tiene la sesión, no un dato del cliente HTTP.
                'empleado_id' => Auth::user()->empleado_id,
                'estado_cotizacion_id' => EstadoCotizacion::where('nombre', Cotizacion::PENDIENTE)->firstOrFail()->id,
            ]);

            $this->guardarLineas($cotizacion, $datos['detalles']);

            return $cotizacion->load(self::RELACIONES);
        });
    }

    /**
     * Reemplaza los datos y las líneas. Solo para cotizaciones pendientes.
     *
     * @param  array<string, mixed>  $datos  datos validados
     */
    public function actualizar(int $id, array $datos): Cotizacion
    {
        return DB::transaction(function () use ($id, $datos) {
            $cotizacion = Cotizacion::with('estado')->lockForUpdate()->findOrFail($id);
            $this->exigirPendiente($cotizacion);

            $cotizacion->fill(Arr::only($datos, ['cliente_id', 'fecha', 'fecha_vencimiento', 'observacion', 'estado_cotizacion_id']));
            $cotizacion->observacion = $datos['observacion'] ?? null;
            $cotizacion->marcarEditado(); // aunque solo cambien las líneas
            $cotizacion->save();

            // Las líneas anteriores van a la papelera (borrado suave auditado, una por una)
            // y se crean las nuevas: así queda constancia de la versión anterior.
            foreach ($cotizacion->detalles()->lockForUpdate()->get() as $linea) {
                $linea->delete();
            }
            $this->guardarLineas($cotizacion, $datos['detalles']);

            return $cotizacion->load(self::RELACIONES);
        });
    }

    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $cotizacion = Cotizacion::with('estado')->lockForUpdate()->findOrFail($id);
            if ($cotizacion->estado?->nombre === Cotizacion::VENDIDA) {
                throw ValidationException::withMessages([
                    'cotizacion' => 'No se puede eliminar una cotización convertida en venta.',
                ]);
            }
            if ($cotizacion->delete() === false) {
                throw new \RuntimeException('No se pudo eliminar la cotización.');
            }
        });
    }

    public function restaurar(int $id): Cotizacion
    {
        return DB::transaction(function () use ($id) {
            $cotizacion = Cotizacion::onlyTrashed()->lockForUpdate()->findOrFail($id);

            if (! Cliente::whereKey($cotizacion->cliente_id)->exists()) {
                throw ValidationException::withMessages([
                    'cotizacion' => 'No se puede restaurar: su cliente está eliminado.',
                ]);
            }
            if ($cotizacion->restore() === false) {
                throw new \RuntimeException('No se pudo restaurar la cotización.');
            }

            return $cotizacion->load(self::RELACIONES);
        });
    }

    /**
     * El precio de cada línea es el precio de venta del producto al guardar:
     * no lo manda el usuario, así no se cambia por error.
     *
     * @param  list<array{producto_id:int,cantidad:numeric-string|float}>  $lineas
     */
    private function guardarLineas(Cotizacion $cotizacion, array $lineas): void
    {
        $precios = Producto::whereKey(array_column($lineas, 'producto_id'))->pluck('precio_venta', 'id');
        foreach ($lineas as $linea) {
            $cotizacion->detalles()->create(Arr::only($linea, ['producto_id', 'cantidad']) + [
                'precio_unitario' => $precios[$linea['producto_id']],
            ]);
        }
    }

    private function exigirPendiente(Cotizacion $cotizacion): void
    {
        if (! $cotizacion->esPendiente()) {
            throw ValidationException::withMessages([
                'cotizacion' => 'Solo se pueden editar cotizaciones en estado Pendiente.',
            ]);
        }
    }

    /**
     * COT-000001, COT-000002… Se calcula dentro de la transacción bloqueando
     * la última fila; el unique de "codigo" protege ante cualquier choque.
     */
    private function siguienteCodigo(): string
    {
        $ultimo = Cotizacion::withTrashed()->lockForUpdate()->orderByDesc('id')->value('codigo');
        $numero = $ultimo ? ((int) substr($ultimo, 4)) + 1 : 1;

        return 'COT-'.str_pad((string) $numero, 6, '0', STR_PAD_LEFT);
    }
}
