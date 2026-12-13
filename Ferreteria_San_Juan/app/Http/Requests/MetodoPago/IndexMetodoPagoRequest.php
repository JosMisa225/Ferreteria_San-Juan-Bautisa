<?php

namespace App\Http\Requests\MetodoPago;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Parámetros del listado de métodos de pago (web y API).
 */
class IndexMetodoPagoRequest extends FormRequest
{
    protected $redirectRoute = 'metodos-pago.index';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:50'],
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
