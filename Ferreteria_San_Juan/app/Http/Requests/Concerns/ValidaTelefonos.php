<?php

namespace App\Http\Requests\Concerns;

use App\Models\Telefono;

/**
 * Lista de teléfonos de un formulario (telefonos[]): descarta las casillas
 * vacías, unifica el formato (9999-0000) y exige al menos uno, sin repetidos.
 */
trait ValidaTelefonos
{
    protected function prepararTelefonos(): void
    {
        if (is_array($this->input('telefonos'))) {
            $this->merge([
                'telefonos' => array_values(array_filter(
                    array_map(fn ($t) => is_string($t) ? Telefono::normalizar($t) : $t, $this->input('telefonos')),
                    fn ($t) => $t !== '' && $t !== null,
                )),
            ]);
        }
    }

    /** @return array<string, mixed> */
    protected function reglasTelefonos(): array
    {
        return [
            'telefonos' => ['required', 'array', 'max:'.Telefono::MAXIMO],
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
            'telefonos.required' => 'Escriba al menos un número de teléfono.',
            'telefonos.*.regex' => Telefono::MENSAJE,
            'telefonos.*.distinct' => 'El teléfono está repetido.',
        ];
    }
}
