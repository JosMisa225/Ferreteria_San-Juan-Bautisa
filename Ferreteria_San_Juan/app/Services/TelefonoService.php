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
     * Agrega los números que falten sin quitar ninguno (persona o empresa ya
     * registrada que se reutiliza). Devuelve si queda al menos un teléfono.
     *
     * @param  list<string>  $numeros  ya validados y sin repetidos
     */
    public function agregar(Persona|Empresa $dueno, array $numeros): bool
    {
        foreach (array_diff($numeros, $dueno->telefonos()->pluck('numero')->all()) as $numero) {
            $dueno->telefonos()->create(['numero' => $numero]);
        }

        return $dueno->telefonos()->exists();
    }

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
