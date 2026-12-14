<?php

namespace App\Services;

use App\Models\Categoria;
use App\Models\EstadoProducto;
use App\Models\Producto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de productos, compartidas por SSR y API.
 * La auditoría (created_by, updated_by, deleted_by) la completa ModelBase.
 */
class ProductoService
{
    /**
     * @param  array<string, mixed>  $datos  datos ya validados
     */
    public function crear(array $datos): Producto
    {
        $foto = $this->guardarFoto($datos['imagen'] ?? null);

        try {
            // refresh() trae los valores por defecto de la BD (existencia = 0).
            // «imagen» no es fillable: solo este servicio la asigna.
            return DB::transaction(function () use ($datos, $foto) {
                $campos = $this->campos($datos);
                // El código siempre sale de la categoría; lockForUpdate: dos registros a la vez no reciben el mismo número.
                $campos['codigo'] = Categoria::lockForUpdate()->findOrFail($campos['categoria_id'])->siguienteCodigo();
                // Todo producto nace Activo y sin existencias; Descontinuado se pone después, al editar.
                $campos['estado_producto_id'] = EstadoProducto::where('nombre', 'Activo')->firstOrFail()->id;
                $producto = new Producto($campos);
                $producto->imagen = $foto;
                $producto->save();

                return $producto->refresh();
            });
        } catch (\Throwable $error) {
            $this->borrarFoto($foto); // la foto no queda huérfana si no se guardó el producto
            throw $error;
        }
    }

    /**
     * @param  array<string, mixed>  $datos  datos ya validados
     */
    public function actualizar(int $id, array $datos): Producto
    {
        $nueva = $this->guardarFoto($datos['imagen'] ?? null);

        try {
            [$producto, $anterior] = DB::transaction(function () use ($id, $datos, $nueva) {
                $producto = Producto::lockForUpdate()->findOrFail($id);
                $anterior = $producto->imagen;
                $producto->fill($this->campos($datos));
                // Con otra categoría (o un código que no es de la suya) recibe el siguiente de su categoría.
                $categoria = Categoria::lockForUpdate()->findOrFail($producto->categoria_id);
                if ($producto->isDirty('categoria_id') || ! $categoria->esCodigoPropio($producto->codigo)) {
                    $producto->codigo = $categoria->siguienteCodigo();
                }
                // La foto solo se reemplaza por otra; no se quita.
                if ($nueva) {
                    $producto->imagen = $nueva;
                }
                $producto->save();

                return [$producto, $anterior];
            });
        } catch (\Throwable $error) {
            $this->borrarFoto($nueva);
            throw $error;
        }
        // La foto anterior se borra solo cuando el cambio ya se guardó.
        if ($anterior !== $producto->imagen) {
            $this->borrarFoto($anterior);
        }

        return $producto;
    }

    /** Campos del producto sin la foto, que se maneja aparte. */
    private function campos(array $datos): array
    {
        return Arr::except($datos, ['imagen', 'codigo']);
    }

    private function guardarFoto(?UploadedFile $archivo): ?string
    {
        return $archivo ? $archivo->store(Producto::CARPETA_IMAGENES, 'local') : null;
    }

    private function borrarFoto(?string $ruta): void
    {
        if ($ruta) {
            Storage::disk('local')->delete($ruta);
        }
    }

    /** Borrado suave: registra deleted_by. */
    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $producto = Producto::lockForUpdate()->findOrFail($id);
            if ($producto->delete() === false) {
                throw new \RuntimeException('No se pudo eliminar el producto.');
            }
        });
    }

    /** Restaura desde la papelera si sus catálogos siguen activos. */
    public function restaurar(int $id): Producto
    {
        return DB::transaction(function () use ($id) {
            $producto = Producto::onlyTrashed()->lockForUpdate()->findOrFail($id);

            $inactivos = collect([
                'categoría' => [$producto->categoria(), true],
                'marca' => [$producto->marca(), $producto->marca_id !== null],
                'unidad de medida' => [$producto->unidadMedida(), true],
                'estado' => [$producto->estadoProducto(), true],
            ])->filter(fn ($par) => $par[1] && ! $par[0]->exists())->keys();

            if ($inactivos->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'producto' => 'No se puede restaurar: su '.$inactivos->join(', ', ' y ').' está eliminada o no existe.',
                ]);
            }

            if ($producto->restore() === false) {
                throw new \RuntimeException('No se pudo restaurar el producto.');
            }

            return $producto;
        });
    }
}
