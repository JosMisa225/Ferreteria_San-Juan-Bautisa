<?php

namespace App\Http\Requests\Venta;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Registrar una venta (web y API). Dos formas:
 *  - directa: cliente (opcional = consumidor final) y líneas producto + cantidad;
 *  - desde cotización: solo cotizacion_id; cliente y líneas salen de la cotización.
 * Precios, ISV, totales, empleado, estado y factura los calcula el servidor.
 */
class StoreVentaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Descarta las filas vacías de reserva del formulario web. */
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
            'metodo_pago_id' => ['required', 'integer', $this->activo('metodos_pago')],
            'cotizacion_id' => ['nullable', 'integer', $this->activo('cotizaciones'), Rule::unique('ventas', 'cotizacion_id')],
            'cliente_id' => ['nullable', 'integer', 'prohibits:cotizacion_id', $this->activo('clientes')],
            'detalles' => ['exclude_with:cotizacion_id', 'required', 'array', 'min:1', 'max:100'],
            'detalles.*' => ['array'],
            'detalles.*.producto_id' => ['required', 'integer', 'distinct', $this->activo('productos')],
            'detalles.*.cantidad' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'metodo_pago_id' => 'método de pago',
            'cotizacion_id' => 'cotización',
            'cliente_id' => 'cliente',
            'detalles' => 'líneas',
            'detalles.*.producto_id' => 'producto',
            'detalles.*.cantidad' => 'cantidad',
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
            'cotizacion_id.unique' => 'Esta cotización ya se convirtió en venta.',
            'cliente_id.prohibits' => 'Al convertir una cotización, el cliente es el de la cotización.',
        ];
    }
}
