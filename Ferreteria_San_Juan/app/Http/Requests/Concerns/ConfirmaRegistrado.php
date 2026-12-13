<?php

namespace App\Http\Requests\Concerns;

/**
 * Persona o empresa que ya existe (por DNI o RTN). Sus datos no se piden ni se
 * cambian: el servicio exige confirmarla repitiendo el documento en
 * confirmar_dni o confirmar_rtn, y solo le agrega los teléfonos nuevos.
 */
trait ConfirmaRegistrado
{
    /**
     * Excluye los datos que no se cambian y deja opcionales los teléfonos.
     *
     * @param  array<string, mixed>  $reglas
     * @param  list<string>  $campos
     * @return array<string, mixed>
     */
    protected function sinDatosDelRegistrado(array $reglas, array $campos): array
    {
        foreach ($campos as $campo) {
            $reglas[$campo] = ['exclude'];
        }
        if (isset($reglas['telefonos'])) {
            $reglas['telefonos'] = array_map(fn ($r) => $r === 'required' ? 'nullable' : $r, $reglas['telefonos']);
        }

        return $reglas;
    }
}
