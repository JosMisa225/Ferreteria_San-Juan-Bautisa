<?php

namespace App\Http\Requests\Proveedor;

use App\Http\Requests\Concerns\ConfirmaRegistrado;
use App\Http\Requests\Concerns\ValidaTelefonos;
use App\Models\Empresa;
use App\Models\Persona;
use App\Rules\CorreoDisponible;
use App\Rules\RazonSocialDisponible;
use App\Rules\RtnDisponible;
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

    /** La empresa de este proveedor: la que se edita o la ya registrada que se reutiliza. */
    protected function empresaPropia(): ?int
    {
        $rtn = $this->input('rtn');

        return $this->empresaId() ?? (is_string($rtn) ? Empresa::withTrashed()->where('rtn', $rtn)->value('id') : null);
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
        $rtn = ['required', 'regex:/^\d{14}$/', new RtnDisponible('empresa')];
        if ($this->empresaId()) {
            $rtn[] = Rule::unique('empresas', 'rtn')->ignore($this->empresaId());
        }

        $reglas = [
            'confirmar_rtn' => ['nullable', 'string'],
            'razon_social' => ['required', 'string', 'min:3', 'max:150', 'regex:'.Empresa::REGEX_RAZON_SOCIAL, new RazonSocialDisponible($this->empresaPropia())],
            'rtn' => $rtn,
            'correo' => ['nullable', 'email', 'max:150', new CorreoDisponible(empresaId: $this->empresaId())],
            'direccion' => ['nullable', 'string', 'min:5', 'max:255', 'regex:/\p{L}/u'],
            'contacto' => ['nullable', 'string', 'min:3', 'max:100', 'regex:'.Persona::REGEX_NOMBRE],
            'categorias' => ['required', 'array', 'min:1'],
            'categorias.*' => ['integer', 'distinct', Rule::exists('categorias', 'id')->whereNull('deleted_at')],
        ] + $this->reglasTelefonos(empresaId: $this->empresaPropia());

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
            'razon_social.regex' => Empresa::MENSAJE_RAZON_SOCIAL,
            'direccion.regex' => 'Escriba una dirección con palabras (barrio, calle, ciudad).',
            'contacto.regex' => 'El nombre de contacto solo admite letras.',
            'categorias.required' => 'Marque al menos una categoría que surte el proveedor.',
            'categorias.min' => 'Marque al menos una categoría que surte el proveedor.',
        ] + $this->mensajesTelefonos();
    }
}
