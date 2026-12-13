<?php

namespace App\Http\Requests\Producto;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Parámetros del listado: búsqueda, filtros y paginación (web y API).
 */
class IndexProductoRequest extends FormRequest
{
    /** Si los parámetros son inválidos en la web, volver al listado limpio. */
    protected $redirectRoute = 'productos.index';

    public function authorize(): bool
    {
        // Sin roles definidos todavía: todo usuario autenticado tiene acceso.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'categoria_id' => ['nullable', 'integer', 'min:1'],
            'estado_producto_id' => ['nullable', 'integer', 'min:1'],
            'stock' => ['nullable', 'in:bajo,agotado'], // bajo: en o bajo el mínimo; agotado: sin existencia
            'ver' => ['nullable', 'in:activos,eliminados'],
            'per_page' => ['nullable', 'integer', 'in:10,15,25,50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Filtros validados, sin valores vacíos ni el número de página.
     *
     * @return array<string, mixed>
     */
    public function filtros(): array
    {
        return collect($this->validated())
            ->except('page')
            ->reject(fn ($valor) => $valor === null || $valor === '')
            ->all();
    }
}
