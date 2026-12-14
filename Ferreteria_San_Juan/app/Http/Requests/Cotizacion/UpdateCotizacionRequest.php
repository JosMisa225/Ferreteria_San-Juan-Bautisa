<?php

namespace App\Http\Requests\Cotizacion;

use App\Models\Cotizacion;
use Illuminate\Validation\Rule;

/**
 * Editar una cotización pendiente: mismos datos y líneas, más el estado.
 * "Vendida" no se puede elegir: la asigna el módulo de Ventas. "Vencida" tampoco:
 * la pone el sistema cuando pasa la fecha de vencimiento (Cotizacion::vencerAtrasadas).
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
                    ->whereNotIn('nombre', [Cotizacion::VENDIDA, Cotizacion::VENCIDA]),
            ],
        ];
    }
}
