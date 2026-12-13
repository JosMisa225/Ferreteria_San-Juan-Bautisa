<?php

namespace App\Http\Resources;

use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representación JSON explícita de un producto.
 *
 * @mixin Producto
 */
class ProductoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $catalogo = fn ($modelo) => $modelo ? ['id' => $modelo->id, 'nombre' => $modelo->nombre] : null;

        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
            'categoria' => $catalogo($this->categoria),
            'marca' => $catalogo($this->marca),
            'modelo' => $this->modelo,
            'medida' => $this->medida,
            'unidad_medida' => $this->unidadMedida ? [
                'id' => $this->unidadMedida->id,
                'nombre' => $this->unidadMedida->nombre,
                'abreviatura' => $this->unidadMedida->abreviatura,
            ] : null,
            'estado' => $catalogo($this->estadoProducto),
            'precio_venta' => $this->precio_venta,
            'existencia' => $this->existencia,
            'existencia_minima' => $this->existencia_minima,
            'bajo_existencia' => $this->bajoExistencia(),
            'imagen_url' => $this->urlImagen(api: $request->is('api/*')),
            'created_by' => $this->created_by,
            'updated_by' => $this->updated_by,
            'deleted_by' => $this->deleted_by,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
