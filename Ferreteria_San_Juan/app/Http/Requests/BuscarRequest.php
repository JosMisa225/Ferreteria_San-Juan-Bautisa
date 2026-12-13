<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Parámetros de los buscadores (web y API). */
class BuscarRequest extends FormRequest
{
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
            'cliente_id' => ['nullable', 'integer', 'min:1'],
            'categoria_id' => ['nullable', 'integer', 'min:1'],
            'proveedor_id' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }

    public function texto(): string
    {
        return (string) $this->validated('q', '');
    }
}
