<?php

namespace App\Http\Requests\Cotizacion;

use App\Models\Cotizacion;
use Illuminate\Validation\Rule;

/**
 * Editar una cotización pendiente: mismos datos y líneas, más el estado.
 * "Convertida" no se puede elegir: la asigna el módulo de Ventas.
 */
class UpdateCotizacionRequest extends StoreCotizacionRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return parent::rules() + [
            'estado_cotizacion_id' => [
                'required',
                'integer',
                Rule::exists('estados_cotizacion', 'id')
                    ->whereNull('deleted_at')
                    ->whereNot('nombre', Cotizacion::CONVERTIDA),
            ],
        ];
    }
}
