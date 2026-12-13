<?php

namespace App\Http\Requests\Vehiculo;

use App\Models\ModeloVehiculo;
use App\Models\Vehiculo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registrar un vehículo (web y API). La marca y el modelo se envían por
 * nombre: el servicio reutiliza los existentes o los crea. El tipo lo define
 * el modelo: solo se pide (tipo_vehiculo_id) cuando el modelo es nuevo.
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

    /** ¿El modelo escrito ya existe en esa marca? (sin distinguir mayúsculas, papelera incluida) */
    public function modeloRegistrado(): bool
    {
        $marca = $this->input('marca');
        $modelo = $this->input('modelo');
        if (! is_string($marca) || ! is_string($modelo)) {
            return false;
        }

        return ModeloVehiculo::withTrashed()
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($modelo)])
            ->whereHas('marca', fn ($m) => $m->withTrashed()->whereRaw('LOWER(nombre) = ?', [mb_strtolower($marca)]))
            ->exists();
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
            // El tipo de un modelo ya registrado no se cambia desde aquí.
            'tipo_vehiculo_id' => $this->modeloRegistrado()
                ? ['exclude']
                : ['required', 'integer', Rule::exists('tipos_vehiculo', 'id')->whereNull('deleted_at')],
            'marca' => ['required', 'string', 'min:2', 'max:50', "regex:/^(?=.*\p{L})[\p{L}\p{N} .&'-]+$/u"],
            'modelo' => ['required', 'string', 'max:50', "regex:/^[\p{L}\p{N} .\/-]+$/u"],
            // unique también considera vehículos en la papelera.
            'placa' => ['required', 'string', 'regex:/^[A-Z0-9]{5,10}$/', Rule::unique('vehiculos', 'placa')->ignore($this->vehiculoId())],
            'anio' => ['nullable', 'integer', 'digits:4', 'between:'.Vehiculo::ANIO_MINIMO.','.(now()->year + 1)],
            'color' => ['nullable', 'string', Rule::in(Vehiculo::COLORES)],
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
            'marca.regex' => 'La marca debe llevar letras (ej. Toyota).',
            'modelo.regex' => 'El modelo solo admite letras, números, espacios, puntos y guiones.',
            'placa.regex' => 'La placa debe tener de 5 a 10 letras y números (ej. HAA1234).',
            'placa.unique' => 'Ya existe un vehículo con esta placa (revise también la papelera).',
            'tipo_vehiculo_id.required' => 'El modelo es nuevo: elija su tipo de vehículo.',
            'color.in' => 'Elija un color de la lista.',
            'anio.digits' => 'Escriba el año con 4 dígitos (ej. 2018).',
            'anio.between' => 'El año debe estar entre '.Vehiculo::ANIO_MINIMO.' y '.(now()->year + 1).'.',
        ];
    }
}
