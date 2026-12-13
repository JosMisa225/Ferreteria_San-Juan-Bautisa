<?php

namespace App\Http\Requests\Concerns;

use App\Models\Persona;
use App\Models\Telefono;
use App\Rules\TelefonoDisponible;

/**
 * Lista de teléfonos de un formulario (telefonos[]): descarta las casillas
 * vacías, unifica el formato (9999-0000) y exige al menos uno, sin repetidos
 * y que no sea de otra persona o empresa (se pasa el dueño propio).
 */
trait ValidaTelefonos
{
    protected function prepararTelefonos(bool $conContactos = false): void
    {
        // Proveedores: cada número puede llevar su contacto (contactos[] en el mismo orden).
        // Se filtran juntos para que cada contacto siga a su número.
        if ($conContactos && is_array($this->input('telefonos'))) {
            $contactos = is_array($this->input('contactos')) ? array_values($this->input('contactos')) : [];
            $filas = [];
            foreach (array_values($this->input('telefonos')) as $i => $numero) {
                $numero = is_string($numero) ? Telefono::normalizar($numero) : $numero;
                if ($numero === '' || $numero === null) {
                    continue;
                }
                $contacto = $contactos[$i] ?? null;
                $contacto = is_string($contacto) ? trim(preg_replace('/\s+/u', ' ', $contacto)) : $contacto;
                $filas[] = [$numero, $contacto === '' ? null : $contacto];
            }
            $this->merge(['telefonos' => array_column($filas, 0), 'contactos' => array_column($filas, 1)]);

            return;
        }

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
    protected function reglasTelefonos(?int $personaId = null, ?int $empresaId = null): array
    {
        return [
            'telefonos' => ['required', 'array', 'max:'.Telefono::MAXIMO],
            'telefonos.*' => ['string', 'regex:'.Telefono::REGEX, 'distinct', new TelefonoDisponible($personaId, $empresaId)],
        ];
    }

    /** Contacto opcional de cada número (proveedores). @return array<string, mixed> */
    protected function reglasContactos(): array
    {
        return [
            'contactos' => ['nullable', 'array'],
            'contactos.*' => ['nullable', 'string', 'min:3', 'max:100', 'regex:'.Persona::REGEX_NOMBRE],
        ];
    }

    /** @return array<string, string> */
    protected function atributosTelefonos(): array
    {
        return ['telefonos' => 'teléfonos', 'telefonos.*' => 'teléfono', 'contactos.*' => 'contacto'];
    }

    /** @return array<string, string> */
    protected function mensajesTelefonos(): array
    {
        return [
            'telefonos.required' => 'Escriba al menos un número de teléfono.',
            'telefonos.*.regex' => Telefono::MENSAJE,
            'telefonos.*.distinct' => 'El teléfono está repetido.',
            'contactos.*.regex' => 'El nombre del contacto solo admite letras.',
        ];
    }
}
