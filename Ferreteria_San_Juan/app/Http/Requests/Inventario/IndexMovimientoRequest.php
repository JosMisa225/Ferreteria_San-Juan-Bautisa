<?php

namespace App\Http\Requests\Inventario;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Parámetros del kardex (web y API).
 */
class IndexMovimientoRequest extends FormRequest
{
    protected $redirectRoute = 'inventario.index';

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
            'producto_id' => ['nullable', 'integer', 'min:1'],
            'tipo_movimiento_id' => ['nullable', 'integer', 'min:1'],
            'origen' => ['nullable', 'in:compra,venta,pedido,ajuste'],
            'fecha_desde' => ['nullable', 'date_format:Y-m-d'],
            'fecha_hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_desde'],
            'ver' => ['nullable', 'in:activos,eliminados'],
            'per_page' => ['nullable', 'integer', 'in:10,15,25,50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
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
