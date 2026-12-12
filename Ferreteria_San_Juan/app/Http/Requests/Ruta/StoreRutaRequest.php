<?php

namespace App\Http\Requests\Ruta;

use App\Models\RolRuta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Validator;

/**
 * Programar una ruta con su personal (web y API).
 * El código, el estado y las horas los asigna el servidor.
 */
class StoreRutaRequest extends FormRequest
{
    public const MAX_PERSONAL = 5;

    public function authorize(): bool
    {
        return true;
    }

    /** El formulario web envía filas de reserva sin empleado: se descartan. */
    protected function prepareForValidation(): void
    {
        if (! $this->expectsJson() && is_array($this->input('personal'))) {
            $this->merge([
                'personal' => array_values(array_filter(
                    $this->input('personal'),
                    fn ($fila) => ! is_array($fila) || filled($fila['empleado_id'] ?? null),
                )),
            ]);
        }
    }

    /** Solo registros activos (no borrados suavemente). */
    private function activo(string $tabla): Exists
    {
        return Rule::exists($tabla, 'id')->whereNull('deleted_at');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'vehiculo_id' => ['required', 'integer', $this->activo('vehiculos')],
            'fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'observacion' => ['nullable', 'string', 'max:2000'],
            'personal' => ['required', 'array', 'min:1', 'max:'.self::MAX_PERSONAL],
            'personal.*' => ['array'],
            'personal.*.empleado_id' => ['required', 'integer', 'distinct', $this->activo('empleados')],
            'personal.*.rol_ruta_id' => ['required', 'integer', $this->activo('roles_ruta')],
        ];
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [function (Validator $validador) {
            if ($validador->errors()->isNotEmpty()) {
                return;
            }
            $conductor = RolRuta::where('nombre', RolRuta::CONDUCTOR)->value('id');
            if (collect($this->input('personal'))->where('rol_ruta_id', $conductor)->count() !== 1) {
                $validador->errors()->add('personal', 'La ruta debe llevar exactamente un conductor.');
            }
        }];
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
            'personal' => 'personal',
            'personal.*.empleado_id' => 'empleado',
            'personal.*.rol_ruta_id' => 'rol',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fecha.after_or_equal' => 'La fecha no puede ser anterior a hoy.',
            'personal.required' => 'Asigne al menos un conductor.',
            'personal.*.empleado_id.distinct' => 'El empleado está repetido en esta ruta.',
        ];
    }
}
