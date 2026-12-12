<?php

namespace App\Http\Requests\Cai;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registrar un CAI (web y API). Las reglas que dependen de otras filas
 * (rangos que se cruzan, facturas ya emitidas, un solo activo) están en CaiService.
 */
class StoreCaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** id del CAI que se edita (null al crear). */
    protected function caiId(): ?int
    {
        return null;
    }

    /** El checkbox sin marcar no se envía: se interpreta como false. */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'activo' => $this->boolean('activo'),
            'codigo' => is_string($this->input('codigo')) ? strtoupper(trim($this->input('codigo'))) : $this->input('codigo'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // unique cuenta también los de la papelera: un código del SAR no se repite.
            'codigo' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9-]+$/', Rule::unique('cai', 'codigo')->ignore($this->caiId())],
            'establecimiento' => ['required', 'regex:/^\d{3}$/'],
            'punto_emision' => ['required', 'regex:/^\d{3}$/'],
            'tipo_documento' => ['required', 'regex:/^\d{2}$/'],
            'rango_inicial' => ['required', 'integer', 'min:1', 'max:99999999'],
            'rango_final' => ['required', 'integer', 'gte:rango_inicial', 'max:99999999'],
            'fecha_limite_emision' => ['required', 'date_format:Y-m-d'],
            'activo' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'codigo' => 'código CAI',
            'establecimiento' => 'establecimiento',
            'punto_emision' => 'punto de emisión',
            'tipo_documento' => 'tipo de documento',
            'rango_inicial' => 'rango inicial',
            'rango_final' => 'rango final',
            'fecha_limite_emision' => 'fecha límite de emisión',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'codigo.regex' => 'El código CAI solo admite letras, números y guiones.',
            'codigo.unique' => 'Ya existe un CAI con este código.',
            'establecimiento.regex' => 'El establecimiento debe tener 3 dígitos (ej. 000).',
            'punto_emision.regex' => 'El punto de emisión debe tener 3 dígitos (ej. 001).',
            'tipo_documento.regex' => 'El tipo de documento debe tener 2 dígitos (01 = factura).',
            'rango_final.gte' => 'El rango final no puede ser menor que el inicial.',
        ];
    }
}
