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

    /** El código se guarda en mayúsculas y sin espacios a los lados: he-001 y HE-001 son el mismo. */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('codigo'))) {
            $this->merge(['codigo' => strtoupper(trim($this->input('codigo')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // unique también considera productos en la papelera.
            // Código interno: letras, números y guiones, sin espacios (HE-0001).
            // Al crear es opcional: vacío, el servidor usa el siguiente de la categoría.
            'codigo' => [$this->productoId() ? 'required' : 'nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9]+(-[A-Za-z0-9]+)*$/', Rule::unique('productos', 'codigo')->ignore($this->productoId())],
            'nombre' => ['required', 'string', 'min:3', 'max:150', 'regex:/\p{L}/u'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'categoria_id' => ['required', 'integer', $this->activo('categorias')],
            'marca_id' => ['nullable', 'integer', $this->activo('marcas')],
            'modelo' => ['nullable', 'string', 'max:50'],
            'medida' => ['nullable', 'string', 'max:50'],
            'unidad_medida_id' => ['required', 'integer', $this->activo('unidades_medida')],
            'estado_producto_id' => ['required', 'integer', $this->activo('estados_producto')],
            'precio_venta' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'existencia_minima' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            // Foto opcional: JPG, PNG o WebP de hasta 2 MB.
            'imagen' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
            'quitar_imagen' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'codigo' => 'código',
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
            'codigo.regex' => 'El código solo admite letras, números y guiones, sin espacios (ej. HE-0001).',
            'nombre.regex' => 'El nombre del producto debe llevar letras.',
            'codigo.unique' => 'Ya existe un producto con este código (revise también la papelera).',
            'imagen.mimes' => 'La foto debe ser JPG, PNG o WebP.',
            'imagen.max' => 'La foto no puede pesar más de 2 MB.',
        ];
    }
}
