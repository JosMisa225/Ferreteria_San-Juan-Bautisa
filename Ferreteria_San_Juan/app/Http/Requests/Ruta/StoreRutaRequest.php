<?php

namespace App\Http\Requests\Ruta;

use App\Queries\RutaQuery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Programar una ruta (web y API): vehículo, fecha, un conductor y de uno a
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

    /** El formulario web envía filas vacías: se descartan. */
    protected function prepareForValidation(): void
    {
        // El campo oculto vacío (sin elegir) llega como «» o [«»]: lista vacía.
        foreach (['ayudantes', 'pedidos'] as $campo) {
            $valor = $this->input($campo);
            if (is_array($valor) || $valor === '') {
                $this->merge([$campo => array_values(array_filter((array) $valor, 'filled'))]);
            }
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
            'ayudantes' => ['required', 'array', 'min:1', 'max:'.self::MAX_AYUDANTES],
            'ayudantes.*' => ['integer', 'distinct', 'different:conductor_id', $this->empleadoCon('ayudante')],
            // Pedidos que lleva (opcional; se pueden agregar después). Las reglas de ciudad y estado las revisa PedidoService.
            'pedidos' => ['nullable', 'array'],
            'pedidos.*' => ['integer', 'distinct', Rule::exists('pedidos', 'id')->whereNull('deleted_at')],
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
            'pedidos' => 'pedidos',
            'pedidos.*' => 'pedido',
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
            'ayudantes.required' => 'Elija al menos un ayudante: el conductor no sale solo.',
            'ayudantes.min' => 'Elija al menos un ayudante: el conductor no sale solo.',
            'conductor_id.exists' => 'Elija un empleado activo con cargo '.$cargos('conductor').'.',
            'ayudantes.*.exists' => 'Cada ayudante debe ser un empleado activo con cargo '.$cargos('ayudante').'.',
            'ayudantes.*.distinct' => 'Un ayudante está repetido.',
            'pedidos.*.exists' => 'Uno de los pedidos elegidos ya no existe.',
            'ayudantes.*.different' => 'El conductor no puede ir también como ayudante.',
            'ayudantes.max' => 'Una ruta lleva como máximo '.self::MAX_AYUDANTES.' ayudantes.',
        ];
    }
}
