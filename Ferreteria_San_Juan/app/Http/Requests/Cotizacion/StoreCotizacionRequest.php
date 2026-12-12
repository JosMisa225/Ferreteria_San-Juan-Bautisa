<?php

namespace App\Http\Requests\Cotizacion;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Crear cotización con sus líneas (web y API).
 * El código, el empleado y el estado inicial los asigna el servidor.
 */
class StoreCotizacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * El formulario web envía filas vacías de reserva: se descartan
     * las que no tienen producto ni cantidad antes de validar.
     */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('detalles'))) {
            $this->merge([
                'detalles' => array_values(array_filter(
                    $this->input('detalles'),
                    fn ($fila) => ! is_array($fila) || filled($fila['producto_id'] ?? null) || filled($fila['cantidad'] ?? null),
                )),
            ]);
        }
    }

    /** Solo registros activos (no borrados suavemente). */
    protected function activo(string $tabla): Exists
    {
        return Rule::exists($tabla, 'id')->whereNull('deleted_at');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cliente_id' => ['required', 'integer', $this->activo('clientes')],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'fecha_vencimiento' => ['required', 'date_format:Y-m-d', 'after_or_equal:fecha'],
            'observacion' => ['nullable', 'string', 'max:2000'],
            'detalles' => ['required', 'array', 'min:1', 'max:100'],
            'detalles.*' => ['array'],
            'detalles.*.producto_id' => ['required', 'integer', 'distinct', $this->activo('productos')],
            'detalles.*.cantidad' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'detalles.*.precio_unitario' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'cliente_id' => 'cliente',
            'fecha' => 'fecha',
            'fecha_vencimiento' => 'fecha de vencimiento',
            'observacion' => 'observación',
            'estado_cotizacion_id' => 'estado',
            'detalles' => 'líneas',
            'detalles.*.producto_id' => 'producto',
            'detalles.*.cantidad' => 'cantidad',
            'detalles.*.precio_unitario' => 'precio unitario',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'detalles.required' => 'Agregue al menos una línea con producto y cantidad.',
            'detalles.min' => 'Agregue al menos una línea con producto y cantidad.',
            'detalles.*.producto_id.distinct' => 'El producto está repetido; sume la cantidad en una sola línea.',
        ];
    }
}
