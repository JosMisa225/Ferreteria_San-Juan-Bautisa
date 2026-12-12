<?php

namespace App\Http\Requests\Vehiculo;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registrar un vehículo (web y API). La marca y el modelo se envían por
 * nombre: el servicio reutiliza los existentes o los crea.
 */
class StoreVehiculoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** ID del vehículo que se edita (null al crear). */
    protected function vehiculoId(): ?int
    {
        $id = $this->route('vehiculo');

        return $id === null ? null : (int) $id;
    }

    protected function prepareForValidation(): void
    {
        $limpio = [];
        foreach (['marca', 'modelo', 'color'] as $campo) {
            if (is_string($this->input($campo))) {
                $limpio[$campo] = preg_replace('/\s+/', ' ', trim($this->input($campo)));
            }
        }
        // «haa-1234» y «HAA 1234» son la misma placa: se guarda HAA1234.
        if (is_string($this->input('placa'))) {
            $limpio['placa'] = mb_strtoupper(preg_replace('/[\s-]+/', '', $this->input('placa')));
        }
        $this->merge($limpio);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tipo_vehiculo_id' => ['required', 'integer', Rule::exists('tipos_vehiculo', 'id')->whereNull('deleted_at')],
            'marca' => ['required', 'string', 'min:2', 'max:50'],
            'modelo' => ['required', 'string', 'max:50'],
            // unique también considera vehículos en la papelera.
            'placa' => ['required', 'string', 'regex:/^[A-Z0-9]{5,10}$/', Rule::unique('vehiculos', 'placa')->ignore($this->vehiculoId())],
            'anio' => ['nullable', 'integer', 'min:1950', 'max:'.(now()->year + 1)],
            'color' => ['nullable', 'string', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tipo_vehiculo_id' => 'tipo de vehículo',
            'marca' => 'marca',
            'modelo' => 'modelo',
            'placa' => 'placa',
            'anio' => 'año',
            'color' => 'color',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'placa.regex' => 'La placa debe tener de 5 a 10 letras y números (ej. HAA1234).',
            'placa.unique' => 'Ya existe un vehículo con esta placa (revise también la papelera).',
        ];
    }
}
