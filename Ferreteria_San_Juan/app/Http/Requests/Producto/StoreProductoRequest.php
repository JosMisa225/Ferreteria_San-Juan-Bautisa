<?php

namespace App\Http\Requests\Producto;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Reglas para crear un producto (web y API usan esta misma clase).
 * created_by / updated_by / deleted_by y existencia no se aceptan del cliente.
 */
class StoreProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** ID del producto que se edita (null al crear). */
    protected function productoId(): ?int
    {
        $id = $this->route('producto');

        return $id === null ? null : (int) $id;
    }

    /**
     * Una clave foránea solo puede apuntar a un registro activo (no borrado suavemente).
     */
    private function activo(string $tabla): Exists
    {
        return Rule::exists($tabla, 'id')->whereNull('deleted_at');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // El código no se recibe: lo asigna el servidor según la categoría (ProductoService).
            'nombre' => ['required', 'string', 'min:3', 'max:150', 'regex:/\p{L}/u'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'categoria_id' => ['required', 'integer', $this->activo('categorias')],
            'marca_id' => ['nullable', 'integer', $this->activo('marcas')],
            'modelo' => ['nullable', 'string', 'max:50'],
            'medida' => ['nullable', 'string', 'max:50'],
            'unidad_medida_id' => ['required', 'integer', $this->activo('unidades_medida')],
            // Todo producto nace Activo (ProductoService); el estado solo se cambia al editar.
            'estado_producto_id' => $this->productoId() === null ? ['exclude'] : ['required', 'integer', $this->activo('estados_producto')],
            'precio_venta' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'existencia_minima' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            // Foto opcional: JPG, PNG o WebP de hasta 2 MB.
            'imagen' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nombre' => 'nombre',
            'descripcion' => 'descripción',
            'categoria_id' => 'categoría',
            'marca_id' => 'marca',
            'modelo' => 'modelo',
            'medida' => 'medida',
            'unidad_medida_id' => 'unidad de medida',
            'estado_producto_id' => 'estado',
            'precio_venta' => 'precio de venta',
            'existencia_minima' => 'existencia mínima',
            'imagen' => 'foto',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.regex' => 'El nombre del producto debe llevar letras.',
            'imagen.mimes' => 'La foto debe ser JPG, PNG o WebP.',
            'imagen.max' => 'La foto no puede pesar más de 2 MB.',
        ];
    }
}
