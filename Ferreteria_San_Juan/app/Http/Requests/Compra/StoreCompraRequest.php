<?php

namespace App\Http\Requests\Compra;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Registrar una compra (web y API): proveedor, factura del proveedor, fecha
 * y líneas producto + cantidad + costo. El empleado que recibe es el usuario
 * autenticado; el total lo calcula el servidor.
 */
class StoreCompraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Formato SAR de una factura: establecimiento-punto de emisión-tipo-correlativo. */
    public const REGEX_FACTURA = '/^\d{3}-\d{3}-\d{2}-\d{8}$/';

    /**
     * Limpia el número de factura (16 dígitos seguidos se escriben con sus
     * guiones: 0010010100004512 → 001-001-01-00004512) y descarta las filas
     * vacías de reserva del formulario web.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('numero_factura_proveedor'))) {
            $numero = trim($this->input('numero_factura_proveedor'));
            if (preg_match('/^(\d{3})(\d{3})(\d{2})(\d{8})$/', $numero, $m)) {
                $numero = "{$m[1]}-{$m[2]}-{$m[3]}-{$m[4]}";
            }
            $this->merge(['numero_factura_proveedor' => $numero]);
        }
        if (is_array($this->input('detalles'))) {
            $this->merge([
                'detalles' => array_values(array_filter(
                    $this->input('detalles'),
                    fn ($fila) => ! is_array($fila) || filled($fila['producto_id'] ?? null)
                        || filled($fila['cantidad'] ?? null) || filled($fila['costo_unitario'] ?? null),
                )),
            ]);
        }
    }

    protected function activo(string $tabla): Exists
    {
        return Rule::exists($tabla, 'id')->whereNull('deleted_at');
    }

    /**
     * Reglas del encabezado, compartidas con la edición.
     *
     * @return array<string, mixed>
     */
    protected function reglasEncabezado(?int $proveedorId, ?int $ignorarId = null): array
    {
        return [
            // Una factura del proveedor se registra una sola vez (incluye la papelera).
            'numero_factura_proveedor' => ['required', 'string', 'regex:'.self::REGEX_FACTURA,
                Rule::unique('compras', 'numero_factura_proveedor')->where('proveedor_id', $proveedorId)->ignore($ignorarId)],
            'fecha' => ['required', 'date', 'before_or_equal:now'],
            'observacion' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $proveedorId = filter_var($this->input('proveedor_id'), FILTER_VALIDATE_INT) ?: null;

        return [
            'proveedor_id' => ['required', 'integer', $this->activo('proveedores')],
            ...$this->reglasEncabezado($proveedorId),
            'detalles' => ['required', 'array', 'min:1', 'max:100'],
            'detalles.*' => ['array'],
            'detalles.*.producto_id' => ['required', 'integer', 'distinct', $this->activo('productos')],
            'detalles.*.cantidad' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'detalles.*.costo_unitario' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'proveedor_id' => 'proveedor',
            'numero_factura_proveedor' => 'número de factura del proveedor',
            'fecha' => 'fecha',
            'observacion' => 'observación',
            'detalles' => 'líneas',
            'detalles.*.producto_id' => 'producto',
            'detalles.*.cantidad' => 'cantidad',
            'detalles.*.costo_unitario' => 'costo unitario',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'numero_factura_proveedor.regex' => 'El número de factura debe tener el formato de la SAR: 000-001-01-00001234 (16 dígitos).',
            'numero_factura_proveedor.unique' => 'Esta factura del proveedor ya está registrada (revise también la papelera).',
            'fecha.before_or_equal' => 'La fecha de la compra no puede ser futura.',
            'detalles.required' => 'Agregue al menos una línea con producto, cantidad y costo.',
            'detalles.min' => 'Agregue al menos una línea con producto, cantidad y costo.',
            'detalles.*.producto_id.distinct' => 'El producto está repetido; sume la cantidad en una sola línea.',
        ];
    }
}
