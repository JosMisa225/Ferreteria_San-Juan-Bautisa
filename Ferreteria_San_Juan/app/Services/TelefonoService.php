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
     * @param  list<?string>|null  $contactos  contacto de cada número, en el mismo orden (proveedores)
     */
    public function agregar(Persona|Empresa $dueno, array $numeros, ?array $contactos = null): bool
    {
        $porNumero = $this->contactosPorNumero($numeros, $contactos);
        foreach (array_diff($numeros, $dueno->telefonos()->pluck('numero')->all()) as $numero) {
            $dueno->telefonos()->create(['numero' => $numero, 'contacto' => $porNumero[$numero] ?? null]);
        }

        return $dueno->telefonos()->exists();
    }

    /**
     * @param  list<string>  $numeros  ya validados y sin repetidos
     * @param  list<?string>|null  $contactos  contacto de cada número, en el mismo orden;
     *                                         null = no se tocan los contactos (clientes)
     */
    public function sincronizar(Persona|Empresa $dueno, array $numeros, ?array $contactos = null): void
    {
        $actuales = $dueno->telefonos()->get();
        $porNumero = $this->contactosPorNumero($numeros, $contactos);

        foreach ($actuales as $telefono) {
            if (! in_array($telefono->numero, $numeros, true)) {
                $telefono->delete();
            } elseif ($contactos !== null && $telefono->contacto !== ($porNumero[$telefono->numero] ?? null)) {
                $telefono->update(['contacto' => $porNumero[$telefono->numero] ?? null]);
            }
        }
        foreach (array_diff($numeros, $actuales->pluck('numero')->all()) as $numero) {
            $dueno->telefonos()->create(['numero' => $numero, 'contacto' => $porNumero[$numero] ?? null]);
        }
    }

    /** @return array<string, ?string> número → contacto */
    private function contactosPorNumero(array $numeros, ?array $contactos): array
    {
        if ($contactos === null) {
            return [];
        }

        return array_combine($numeros, array_map(fn ($i) => $contactos[$i] ?? null, array_keys($numeros))) ?: [];
    }
}
