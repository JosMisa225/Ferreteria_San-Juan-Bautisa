<?php

namespace App\Http\Requests\Reporte;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Rango de fechas de los reportes (web y API). Sin fechas: el mes en curso.
 * Hasta un año por consulta y nunca fechas futuras.
 */
class ReporteRequest extends FormRequest
{
    public const DIAS_MAXIMOS = 366;

    protected $redirectRoute = 'reportes.index';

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
            'desde' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:desde'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            [$desde, $hasta] = $this->rango();
            if ($desde->diffInDays($hasta) >= self::DIAS_MAXIMOS) {
                $validator->errors()->add('hasta', 'El rango puede ser de hasta un año.');
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'desde.before_or_equal' => 'La fecha inicial no puede ser futura.',
            'hasta.before_or_equal' => 'La fecha final no puede ser futura.',
            'hasta.after_or_equal' => 'La fecha final debe ser igual o posterior a la inicial.',
        ];
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public function rango(): array
    {
        $hoy = CarbonImmutable::today();
        $desde = $this->filled('desde') ? CarbonImmutable::createFromFormat('!Y-m-d', $this->input('desde')) : $hoy->startOfMonth();
        $hasta = $this->filled('hasta') ? CarbonImmutable::createFromFormat('!Y-m-d', $this->input('hasta')) : $hoy;

        return [$desde, $hasta->lessThan($desde) ? $desde : $hasta];
    }
}
