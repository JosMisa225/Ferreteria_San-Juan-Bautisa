<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\Persona;

/**
 * Sincroniza los teléfonos de una persona o empresa con la lista del
 * formulario: conserva los que siguen, envía a la papelera los quitados
 * (uno por uno, para que ModelBase registre deleted_by) y crea los nuevos.
 * Debe llamarse dentro de una transacción.
 */
class TelefonoService
{
    /**
     * @param  list<string>  $numeros  ya validados y sin repetidos
     */
    public function sincronizar(Persona|Empresa $dueno, array $numeros): void
    {
        $actuales = $dueno->telefonos()->get();

        foreach ($actuales as $telefono) {
            if (! in_array($telefono->numero, $numeros, true)) {
                $telefono->delete();
            }
        }
        foreach (array_diff($numeros, $actuales->pluck('numero')->all()) as $numero) {
            $dueno->telefonos()->create(['numero' => $numero]);
        }
    }
}
