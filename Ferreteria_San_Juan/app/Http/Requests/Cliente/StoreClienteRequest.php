<?php

namespace App\Http\Requests\Cliente;

use App\Http\Requests\Concerns\ConfirmaRegistrado;
use App\Http\Requests\Concerns\ValidaTelefonos;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Persona;
use App\Rules\CorreoDisponible;
use App\Rules\RazonSocialDisponible;
use App\Rules\RtnDisponible;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Crear cliente. Según "tipo" se validan los datos de la persona (natural)
 * o de la empresa (jurídico). Web y API usan esta misma clase.
 * Si el DNI o el RTN ya está registrado (un empleado, un proveedor...), el
 * servicio pide confirmarlo (confirmar_dni / confirmar_rtn) y lo reutiliza.
 */
class StoreClienteRequest extends FormRequest
{
    use ConfirmaRegistrado;
    use ValidaTelefonos;

    protected function prepareForValidation(): void
    {
        $this->prepararTelefonos();
    }

    public function authorize(): bool
    {
        return true;
    }

    /** Tipo de cliente que se valida. */
    protected function tipo(): ?string
    {
        return $this->input('tipo');
    }

    /** Persona o empresa que se ignora en los unique: al crear, la ya registrada con ese DNI o RTN. */
    protected function personaId(): ?int
    {
        $dni = $this->input('dni');

        return is_string($dni) ? Persona::withTrashed()->where('dni', $dni)->value('id') : null;
    }

    protected function empresaId(): ?int
    {
        $rtn = $this->input('rtn');

        return $this->tipo() === Cliente::JURIDICO && is_string($rtn) ? Empresa::withTrashed()->where('rtn', $rtn)->value('id') : null;
    }

    /**
     * ¿El documento ya es de una persona o empresa registrada? Entonces sus
     * datos no se piden: el servicio exige confirmarlo y la reutiliza tal cual.
     */
    protected function registrado(): bool
    {
        return ($this->tipo() === Cliente::NATURAL ? $this->personaId() : $this->empresaId()) !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $reglas = [
            'tipo' => ['required', Rule::in([Cliente::NATURAL, Cliente::JURIDICO])],
        ];

        if ($this->tipo() === Cliente::NATURAL) {
            $reglas += [
                // DNI hondureño: 13 dígitos sin guiones. Obligatorio para clientes.
                'dni' => ['required', 'regex:/^\d{13}$/', Rule::unique('personas', 'dni')->ignore($this->personaId())],
                'rtn' => ['nullable', 'regex:/^\d{14}$/', Rule::unique('personas', 'rtn')->ignore($this->personaId()), new RtnDisponible('persona')],
                'nombre' => ['required', 'string', 'max:100', 'regex:'.Persona::REGEX_NOMBRE],
                'apellido' => ['required', 'string', 'max:100', 'regex:'.Persona::REGEX_NOMBRE],
                'sexo' => ['nullable', 'in:M,F'],
                'correo' => ['nullable', 'email', 'max:150', new CorreoDisponible(personaId: $this->personaId())],
            ];
        }

        if ($this->tipo() === Cliente::JURIDICO) {
            $reglas += [
                // RTN hondureño: 14 dígitos sin guiones.
                'razon_social' => ['required', 'string', 'min:3', 'max:150', 'regex:'.Empresa::REGEX_RAZON_SOCIAL, new RazonSocialDisponible($this->empresaId())],
                'rtn' => ['required', 'regex:/^\d{14}$/', Rule::unique('empresas', 'rtn')->ignore($this->empresaId()), new RtnDisponible('empresa')],
                'correo' => ['nullable', 'email', 'max:150', new CorreoDisponible(empresaId: $this->empresaId())],
                'direccion' => ['nullable', 'string', 'min:5', 'max:255', 'regex:/\p{L}/u'],
            ];
        }

        // Teléfonos de la persona (natural) o de la empresa (jurídico).
        $reglas += $this->reglasTelefonos(
            $this->tipo() === Cliente::NATURAL ? $this->personaId() : null,
            $this->tipo() === Cliente::JURIDICO ? $this->empresaId() : null,
        ) + ['confirmar_dni' => ['nullable', 'string'], 'confirmar_rtn' => ['nullable', 'string']];

        if ($this->registrado()) { // ya registrada: sus datos no se piden
            $reglas = $this->sinDatosDelRegistrado($reglas, $this->tipo() === Cliente::NATURAL
                ? ['rtn', 'nombre', 'apellido', 'sexo', 'correo']
                : ['razon_social', 'correo', 'direccion']);
        }

        return $reglas;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tipo' => 'tipo de cliente',
            'dni' => 'DNI',
            'rtn' => 'RTN',
            'nombre' => 'nombre',
            'apellido' => 'apellido',
            'sexo' => 'sexo',
            'correo' => 'correo',
            'razon_social' => 'razón social',
            'direccion' => 'dirección',
        ] + $this->atributosTelefonos();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dni.regex' => 'El DNI debe tener 13 dígitos, sin guiones.',
            'rtn.regex' => 'El RTN debe tener 14 dígitos, sin guiones.',
            'razon_social.regex' => Empresa::MENSAJE_RAZON_SOCIAL,
            'direccion.regex' => 'Escriba una dirección con palabras (barrio, calle, ciudad).',
            'nombre.regex' => 'El nombre solo admite letras.',
            'apellido.regex' => 'El apellido solo admite letras.',
            'dni.unique' => 'Ya existe una persona con este DNI.',
            'rtn.unique' => 'Ya existe un registro con este RTN.',
            'correo.unique' => 'Ya existe una persona con este correo.',
        ] + $this->mensajesTelefonos();
    }
}
