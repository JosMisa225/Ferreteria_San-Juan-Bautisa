<?php

namespace App\Http\Requests\Proveedor;

use App\Http\Requests\Concerns\ConfirmaRegistrado;
use App\Http\Requests\Concerns\ValidaTelefonos;
use App\Models\Empresa;
use App\Rules\CorreoDisponible;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registrar un proveedor: datos de su empresa, sus teléfonos, el nombre de
 * quien atiende (opcional) y las categorías que surte (al menos una).
 * Si el RTN ya es de una empresa registrada (p. ej. un cliente jurídico),
 * hay que confirmarlo repitiendo el RTN en confirmar_rtn: ProveedorService
 * reutiliza esa empresa sin cambiar sus datos.
 */
class StoreProveedorRequest extends FormRequest
{
    use ConfirmaRegistrado;
    use ValidaTelefonos;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->prepararTelefonos();
    }

    /** Empresa que se ignora en el unique del RTN (al editar). */
    protected function empresaId(): ?int
    {
        return null;
    }

    /**
     * Al crear, ¿el RTN ya es de una empresa registrada? Entonces sus datos no
     * se piden: el servicio exige confirmarlo y la reutiliza tal cual.
     */
    protected function registrado(): bool
    {
        $rtn = $this->input('rtn');

        return $this->empresaId() === null && is_string($rtn) && Empresa::withTrashed()->where('rtn', $rtn)->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rtn = ['required', 'regex:/^\d{14}$/'];
        if ($this->empresaId()) {
            $rtn[] = Rule::unique('empresas', 'rtn')->ignore($this->empresaId());
        }

        $reglas = [
            'confirmar_rtn' => ['nullable', 'string'],
            'razon_social' => ['required', 'string', 'max:150'],
            'rtn' => $rtn,
            'correo' => ['nullable', 'email', 'max:150', new CorreoDisponible(empresaId: $this->empresaId())],
            'direccion' => ['nullable', 'string', 'max:255'],
            'contacto' => ['nullable', 'string', 'max:100'],
            'categorias' => ['required', 'array', 'min:1'],
            'categorias.*' => ['integer', 'distinct', Rule::exists('categorias', 'id')->whereNull('deleted_at')],
        ] + $this->reglasTelefonos();

        return $this->registrado() ? $this->sinDatosDelRegistrado($reglas, ['razon_social', 'correo', 'direccion']) : $reglas;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'razon_social' => 'razón social',
            'rtn' => 'RTN',
            'correo' => 'correo',
            'direccion' => 'dirección',
            'contacto' => 'persona de contacto',
            'categorias' => 'categorías',
            'categorias.*' => 'categoría',
        ] + $this->atributosTelefonos();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rtn.regex' => 'El RTN debe tener 14 dígitos, sin guiones.',
            'rtn.unique' => 'Ya existe otra empresa con este RTN.',
            'categorias.required' => 'Marque al menos una categoría que surte el proveedor.',
            'categorias.min' => 'Marque al menos una categoría que surte el proveedor.',
        ] + $this->mensajesTelefonos();
    }
}
