<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * El RTN identifica a un solo contribuyente. Las personas (clientes
 * naturales) y las empresas guardan su RTN en tablas distintas: esta regla
 * revisa la otra tabla. El unique de la propia tabla lo hace cada formulario.
 *
 *  - para = 'empresa': el RTN no puede ser ya de una persona.
 *  - para = 'persona': el RTN no puede ser ya de una empresa.
 */
class RtnDisponible implements ValidationRule
{
    public function __construct(private string $para) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        if ($this->para === 'empresa') {
            $persona = DB::table('personas')->where('rtn', $value)->first(['primer_nombre', 'primer_apellido']);
            if ($persona !== null) {
                $fail("Este RTN ya es de {$persona->primer_nombre} {$persona->primer_apellido}, registrado como persona (cliente natural). Un proveedor o cliente jurídico necesita el RTN de una empresa.");
            }

            return;
        }

        $empresa = DB::table('empresas')->where('rtn', $value)->value('razon_social');
        if ($empresa !== null) {
            $fail("Este RTN ya es de la empresa «{$empresa}».");
        }
    }
}
