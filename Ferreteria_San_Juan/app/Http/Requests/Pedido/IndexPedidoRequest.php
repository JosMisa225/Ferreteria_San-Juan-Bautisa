<?php

namespace App\Http\Requests\Pedido;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Parámetros del listado de pedidos (web y API).
 */
class IndexPedidoRequest extends FormRequest
{
    protected $redirectRoute = 'pedidos.index';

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
        $hasta = ['nullable', 'date_format:Y-m-d'];
        if ($this->filled('fecha_desde')) {
            $hasta[] = 'after_or_equal:fecha_desde';
        }

        return [
            'q' => ['nullable', 'string', 'max:100'],
            'estado_pedido_id' => ['nullable', 'integer', 'min:1'],
            'tipo_entrega_id' => ['nullable', 'integer', 'min:1'],
            'canal_pedido_id' => ['nullable', 'integer', 'min:1'],
            'ruta_id' => ['nullable', 'integer', 'min:1'],
            'venta_id' => ['nullable', 'integer', 'min:1'],
            'fecha_desde' => ['nullable', 'date_format:Y-m-d'],
            'fecha_hasta' => $hasta,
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
