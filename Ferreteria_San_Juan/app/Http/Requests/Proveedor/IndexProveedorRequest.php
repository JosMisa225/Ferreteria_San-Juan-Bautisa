<?php

namespace App\Http\Requests\Proveedor;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Parámetros del listado de proveedores (web y API).
 */
class IndexProveedorRequest extends FormRequest
{
    protected $redirectRoute = 'proveedores.index';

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
