<?php

namespace App\Http\Requests\Concerns;

use App\Models\Telefono;

/**
 * Lista de teléfonos de un formulario (telefonos[]): limpia espacios,
 * descarta las casillas vacías y valida formato, máximo y repetidos.
 */
trait ValidaTelefonos
{
    protected function prepararTelefonos(): void
    {
        if (is_array($this->input('telefonos'))) {
            $this->merge([
                'telefonos' => array_values(array_filter(
                    array_map(fn ($t) => is_string($t) ? preg_replace('/\s+/', ' ', trim($t)) : $t, $this->input('telefonos')),
                    fn ($t) => $t !== '' && $t !== null,
                )),
            ]);
        }
    }

    /** @return array<string, mixed> */
    protected function reglasTelefonos(): array
    {
        return [
            'telefonos' => ['nullable', 'array', 'max:'.Telefono::MAXIMO],
            'telefonos.*' => ['string', 'regex:'.Telefono::REGEX, 'distinct'],
        ];
    }

    /** @return array<string, string> */
    protected function atributosTelefonos(): array
    {
        return ['telefonos' => 'teléfonos', 'telefonos.*' => 'teléfono'];
    }

    /** @return array<string, string> */
    protected function mensajesTelefonos(): array
    {
        return [
            'telefonos.*.regex' => 'Teléfono no válido (ej. 2782-0000 o +504 9999-9999).',
            'telefonos.*.distinct' => 'El teléfono está repetido.',
        ];
    }
}
