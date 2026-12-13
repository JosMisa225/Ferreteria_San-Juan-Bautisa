<?php

namespace App\Http\Requests\Concerns;

use App\Models\Persona;

/**
 * Nombres, apellidos y fecha de nacimiento de una persona (cliente natural o
 * empleado). Primer nombre y primer apellido obligatorios; los segundos,
 * opcionales. La fecha de nacimiento es obligatoria y la persona debe ser
 * mayor de edad (el DNI se emite a los 18).
 */
trait ValidaNombrePersona
{
    /** Quita espacios de más: «  José   Luis » → «José Luis». */
    protected function prepararNombre(): void
    {
        $limpio = [];
        foreach (Persona::CAMPOS_NOMBRE as $campo) {
            if (is_string($this->input($campo))) {
                $limpio[$campo] = preg_replace('/\s+/u', ' ', trim($this->input($campo)));
            }
        }
        $this->merge($limpio);
    }

    /** @return array<string, mixed> */
    protected function reglasNombre(): array
    {
        $nombre = ['string', 'max:50', 'regex:'.Persona::REGEX_NOMBRE];
        $limite = now()->subYears(Persona::EDAD_MINIMA)->toDateString();

        return [
            'primer_nombre' => ['required', ...$nombre],
            'segundo_nombre' => ['nullable', ...$nombre],
            'primer_apellido' => ['required', ...$nombre],
            'segundo_apellido' => ['nullable', ...$nombre],
            'fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:'.$limite],
        ];
    }

    /** @return array<string, string> */
    protected function atributosNombre(): array
    {
        return [
            'primer_nombre' => 'primer nombre',
            'segundo_nombre' => 'segundo nombre',
            'primer_apellido' => 'primer apellido',
            'segundo_apellido' => 'segundo apellido',
            'fecha_nacimiento' => 'fecha de nacimiento',
        ];
    }

    /** @return array<string, string> */
    protected function mensajesNombre(): array
    {
        $mensajes = [];
        foreach (Persona::CAMPOS_NOMBRE as $campo) {
            $mensajes["$campo.regex"] = 'El '.str_replace('_', ' ', $campo).' solo admite letras.';
        }

        return $mensajes + [
            'fecha_nacimiento.before_or_equal' => 'Debe ser mayor de '.Persona::EDAD_MINIMA.' años.',
            'fecha_nacimiento.after_or_equal' => 'Revise el año de nacimiento.',
            'fecha_nacimiento.date_format' => 'Escriba una fecha válida (día, mes y año).',
        ];
    }
}
