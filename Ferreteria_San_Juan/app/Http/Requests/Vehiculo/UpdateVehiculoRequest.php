<?php

namespace App\Http\Requests\Vehiculo;

use App\Models\Vehiculo;
use Illuminate\Validation\Rule;

/**
 * Editar un vehículo: solo la placa (por si se escribió mal o se repuso) y el
 * color (se repinta). Tipo, marca, modelo y año no cambian en la vida real;
 * si se enviaran, se ignoran.
 */
class UpdateVehiculoRequest extends StoreVehiculoRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // unique también considera vehículos en la papelera; puede seguir siendo la suya.
            'placa' => ['required', 'string', 'regex:/^[A-Z0-9]{5,10}$/', Rule::unique('vehiculos', 'placa')->ignore($this->vehiculoId())],
            'color' => ['nullable', 'string', Rule::in(Vehiculo::COLORES)],
        ];
    }
}
