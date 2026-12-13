<?php

namespace App\Http\Requests\Ruta;

use App\Queries\RutaQuery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Programar una ruta (web y API): vehículo, fecha, un conductor y hasta
 * MAX_AYUDANTES ayudantes, cada uno con un cargo permitido para ese papel
 * (config/ferreteria.php). El código, el estado y las horas los asigna el
 * servidor; RutaService comprueba que nadie esté en otra ruta ese día.
 */
class StoreRutaRequest extends FormRequest
{
    public const MAX_AYUDANTES = 4;

    public function authorize(): bool
    {
        return true;
    }

    /** El formulario web envía casillas sin marcar o filas vacías: se descartan. */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('ayudantes'))) {
            $this->merge(['ayudantes' => array_values(array_filter($this->input('ayudantes'), 'filled'))]);
        }
    }

    /** Empleado activo con uno de los cargos del papel ('conductor' o 'ayudante'). */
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
            'ayudantes' => ['nullable', 'array', 'max:'.self::MAX_AYUDANTES],
            'ayudantes.*' => ['integer', 'distinct', 'different:conductor_id', $this->empleadoCon('ayudante')],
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
            'ayudantes' => 'ayudantes',
            'ayudantes.*' => 'ayudante',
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
            'conductor_id.exists' => 'Elija un empleado activo con cargo '.$cargos('conductor').'.',
            'ayudantes.*.exists' => 'Cada ayudante debe ser un empleado activo con cargo '.$cargos('ayudante').'.',
            'ayudantes.*.distinct' => 'Un ayudante está repetido.',
            'ayudantes.*.different' => 'El conductor no puede ir también como ayudante.',
            'ayudantes.max' => 'Una ruta lleva como máximo '.self::MAX_AYUDANTES.' ayudantes.',
        ];
    }
}
