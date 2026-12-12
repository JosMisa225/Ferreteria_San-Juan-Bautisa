<?php

namespace App\Http\Requests\Cliente;

use App\Models\Cliente;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Parámetros del listado de clientes (web y API).
 */
class IndexClienteRequest extends FormRequest
{
    protected $redirectRoute = 'clientes.index';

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
            'tipo' => ['nullable', 'in:'.Cliente::NATURAL.','.Cliente::JURIDICO],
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
