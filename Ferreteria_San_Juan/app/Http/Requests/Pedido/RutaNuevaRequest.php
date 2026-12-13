<?php

namespace App\Http\Requests\Pedido;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Crear una ruta programada desde un pedido y asignárselo en el mismo paso.
 * Solo pide vehículo y fecha: el conductor y los repartidores se asignan
 * después en Rutas (el conductor es obligatorio para iniciarla).
 */
class RutaNuevaRequest extends FormRequest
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
            'vehiculo_id' => ['required', 'integer', Rule::exists('vehiculos', 'id')->whereNull('deleted_at')],
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['vehiculo_id' => 'vehículo', 'fecha' => 'fecha de la ruta'];
    }
}
