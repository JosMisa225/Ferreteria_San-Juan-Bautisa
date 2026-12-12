<?php

namespace App\Http\Requests\Direccion;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Parámetros del listado de direcciones de clientes (web y API).
 */
class IndexDireccionRequest extends FormRequest
{
    protected $redirectRoute = 'direcciones.index';

    public function authorize(): bool
    {
        // Sin roles definidos para este módulo: todo usuario autenticado tiene acceso.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'cliente_id' => ['nullable', 'integer', 'min:1'],
            'ciudad' => ['nullable', 'string', 'max:100'],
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
