<?php

namespace App\Http\Requests\Ruta;

use App\Queries\RutaQuery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Programar una ruta (web y API): vehículo, fecha, un conductor y de uno a
 * MAX_REPARTIDORES repartidores, cada uno con un cargo permitido para ese papel
 * (config/ferreteria.php). El código, el estado y las horas los asigna el
 * servidor; RutaService comprueba que nadie esté en otra ruta ese día.
 */
class StoreRutaRequest extends FormRequest
{
    public const MAX_REPARTIDORES = 4;

    public function authorize(): bool
    {
        return true;
    }

    /** El formulario web envía casillas sin marcar o filas vacías: se descartan. */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('repartidores'))) {
            $this->merge(['repartidores' => array_values(array_filter($this->input('repartidores'), 'filled'))]);
        }
    }

    /** Empleado activo con uno de los cargos del papel ('conductor' o 'repartidor'). */
    private function empleadoCon(string $papel): Exists
    {
        return Rule::exists('empleados', 'id')->whereNull('deleted_at')
            ->whereIn('cargo_id', app(RutaQuery::class)->cargos($papel)->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'vehiculo_id' => ['required', 'integer', Rule::exists('vehiculos', 'id')->whereNull('deleted_at')],
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'observacion' => ['nullable', 'string', 'max:2000'],
            'conductor_id' => ['required', 'integer', $this->empleadoCon('conductor')],
            'repartidores' => ['required', 'array', 'min:1', 'max:'.self::MAX_REPARTIDORES],
            'repartidores.*' => ['integer', 'distinct', 'different:conductor_id', $this->empleadoCon('repartidor')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'vehiculo_id' => 'vehículo',
            'fecha' => 'fecha',
            'observacion' => 'observación',
            'conductor_id' => 'conductor',
            'repartidores' => 'repartidores',
            'repartidores.*' => 'repartidor',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $cargos = fn (string $papel) => implode(' o ', config("ferreteria.rutas.cargos_$papel", []));

        return [
            'fecha.after_or_equal' => 'La fecha no puede ser anterior a hoy.',
            'conductor_id.required' => 'Elija el conductor: sin conductor no hay viaje.',
            'repartidores.required' => 'Elija al menos un repartidor: el conductor no sale solo.',
            'repartidores.min' => 'Elija al menos un repartidor: el conductor no sale solo.',
            'conductor_id.exists' => 'Elija un empleado activo con cargo '.$cargos('conductor').'.',
            'repartidores.*.exists' => 'Cada repartidor debe ser un empleado activo con cargo '.$cargos('repartidor').'.',
            'repartidores.*.distinct' => 'Un repartidor está repetido.',
            'repartidores.*.different' => 'El conductor no puede ir también como repartidor.',
            'repartidores.max' => 'Una ruta lleva como máximo '.self::MAX_REPARTIDORES.' repartidores.',
        ];
    }
}
