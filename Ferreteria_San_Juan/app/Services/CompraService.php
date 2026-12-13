<?php

namespace App\Services;

use App\Models\Compra;
use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de compras (SSR y API). Cada operación es una sola transacción:
 * compra, líneas y movimientos de inventario se guardan todos o ninguno.
 *
 * Reglas:
 *  - registrar suma la existencia de cada producto («Entrada por compra»);
 *  - editar solo cambia el encabezado (factura, fecha, observación);
 *  - eliminar revierte la existencia («Ajuste negativo» ligado a la compra)
 *    y falla si esa mercadería ya se vendió; restaurar la vuelve a sumar.
 */
class CompraService
{
    public const RELACIONES = [
        'proveedor.empresa', 'empleado.persona', 'detalles.producto.unidadMedida',
    ];

    public function __construct(private InventarioService $inventario) {}

    /**
     * @param  array<string, mixed>  $datos  datos validados
     */
    public function crear(array $datos): Compra
    {
        return DB::transaction(function () use ($datos) {
            // El proveedor no debe ir a la papelera mientras se registra su compra.
            $proveedor = Proveedor::with('categorias')->whereKey($datos['proveedor_id'])->lockForUpdate()->firstOrFail();
            $categorias = $proveedor->categorias->pluck('nombre', 'id');
            $productos = $this->bloquearProductos(array_column($datos['detalles'], 'producto_id'), activos: true);
            $fecha = Carbon::parse($datos['fecha']);

            $compra = Compra::create([
                'proveedor_id' => $datos['proveedor_id'],
                'empleado_id' => Auth::user()->empleado_id, // quien recibe la mercadería
                'numero_factura_proveedor' => $datos['numero_factura_proveedor'],
                'fecha' => $fecha,
                'observacion' => $datos['observacion'] ?? null,
            ]);

            foreach ($datos['detalles'] as $i => $linea) {
                $producto = $productos[$linea['producto_id']] ?? throw ValidationException::withMessages([
                    "detalles.{$i}.producto_id" => 'El producto ya no está disponible.',
                ]);
                // Cada proveedor solo surte las categorías que tiene asignadas.
                if (! $categorias->has($producto->categoria_id)) {
                    throw ValidationException::withMessages([
                        "detalles.{$i}.producto_id" => "{$producto->nombre}: este proveedor no surte esa categoría. Agréguesela en su ficha si es correcto.",
                    ]);
                }
                $compra->detalles()->create($linea);
                $this->inventario->registrar(
                    $producto, 'Entrada por compra', (float) $linea['cantidad'], ['compra_id' => $compra->id], fecha: $fecha,
                );
            }

            return $compra->load(self::RELACIONES);
        });
    }

    /**
     * @param  array{numero_factura_proveedor:string,fecha:string,observacion?:string|null}  $datos
     */
    public function actualizar(int $id, array $datos): Compra
    {
        return DB::transaction(function () use ($id, $datos) {
            $compra = Compra::lockForUpdate()->findOrFail($id);
            $compra->update([
                'numero_factura_proveedor' => $datos['numero_factura_proveedor'],
                'fecha' => Carbon::parse($datos['fecha']),
                'observacion' => $datos['observacion'] ?? null,
            ]);

            return $compra->load(self::RELACIONES);
        });
    }

    /** Envía la compra a la papelera y resta del inventario lo que había sumado. */
    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $compra = Compra::with('detalles')->lockForUpdate()->findOrFail($id);
            $productos = $this->bloquearProductos($compra->detalles->pluck('producto_id')->all());

            foreach ($compra->detalles as $linea) {
                $this->inventario->registrar(
                    $productos[$linea->producto_id], 'Ajuste negativo', (float) $linea->cantidad, ['compra_id' => $compra->id],
                    "Reversión por eliminación de la compra #{$compra->id}", campoError: 'compra',
                );
            }

            if ($compra->delete() === false) {
                throw new \RuntimeException('No se pudo eliminar la compra.');
            }
        });
    }

    /** Saca la compra de la papelera y vuelve a sumar su mercadería. */
    public function restaurar(int $id): Compra
    {
        return DB::transaction(function () use ($id) {
            $compra = Compra::onlyTrashed()->with('detalles')->lockForUpdate()->findOrFail($id);
            if (! Proveedor::whereKey($compra->proveedor_id)->exists()) {
                throw ValidationException::withMessages([
                    'compra' => 'Restaure primero el proveedor de esta compra.',
                ]);
            }
            if ($compra->restore() === false) {
                throw new \RuntimeException('No se pudo restaurar la compra.');
            }

            $productos = $this->bloquearProductos($compra->detalles->pluck('producto_id')->all());
            foreach ($compra->detalles as $linea) {
                $this->inventario->registrar(
                    $productos[$linea->producto_id], 'Entrada por compra', (float) $linea->cantidad, ['compra_id' => $compra->id],
                    "Restauración de la compra #{$compra->id}",
                );
            }

            return $compra->load(self::RELACIONES);
        });
    }

    /**
     * Bloquea los productos en orden de id (evita bloqueos cruzados con ventas).
     * Al revertir se incluyen productos en la papelera: su existencia también cuenta.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Producto>
     */
    private function bloquearProductos(array $ids, bool $activos = false): Collection
    {
        return Producto::query()
            ->when(! $activos, fn ($q) => $q->withTrashed())
            ->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    }
}
