<?php

namespace App\Http\Requests\Inventario;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registrar un ajuste de inventario (web y API) preguntando «¿cuántos hay
 * realmente?». El servidor compara con la existencia del sistema y registra
 * la diferencia como Ajuste positivo o negativo. El motivo sale de una lista
 * (config/ferreteria.php); con «Otro» el detalle es obligatorio.
 * El empleado y la fecha los pone el servidor.
 */
class StoreAjusteRequest extends FormRequest
{
    public const OTRO = 'Otro';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('detalle'))) {
            $this->merge(['detalle' => trim($this->input('detalle')) ?: null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'producto_id' => ['required', 'integer', Rule::exists('productos', 'id')->whereNull('deleted_at')],
            'existencia_real' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'motivo' => ['required', 'string', Rule::in(config('ferreteria.motivos_ajuste'))],
            'detalle' => ['nullable', 'string', 'min:5', 'max:200', 'required_if:motivo,'.self::OTRO],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'producto_id' => 'producto',
            'existencia_real' => 'cantidad contada',
            'motivo' => 'motivo',
            'detalle' => 'detalle',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo.in' => 'Elija un motivo de la lista.',
            'detalle.required_if' => 'Con el motivo «Otro», explique qué pasó.',
        ];
    }
}
