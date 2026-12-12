<?php

namespace App\Http\Requests\Empleado;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Parámetros del listado de empleados (web y API). El permiso de
 * administrador lo exige la ruta (can:administrar-empleados).
 */
class IndexEmpleadoRequest extends FormRequest
{
    protected $redirectRoute = 'empleados.index';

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
            'q' => ['nullable', 'string', 'max:100'],
            'cargo_id' => ['nullable', 'integer', 'min:1'],
            'rol_id' => ['nullable', 'integer', 'min:1'],
            'cuenta' => ['nullable', 'in:con,sin'],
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
