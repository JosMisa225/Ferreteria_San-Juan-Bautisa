<?php

namespace App\Rules;

use App\Models\Telefono;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Un teléfono pertenece a un solo dueño: no puede estar registrado (activo)
 * en otra persona ni en otra empresa. Se ignora al propio dueño, que puede
 * ser la misma empresa como cliente y proveedor.
 */
class TelefonoDisponible implements ValidationRule
{
    public function __construct(
        private ?int $personaId = null,
        private ?int $empresaId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match(Telefono::REGEX, $value)) {
            return; // el formato lo revisa su propia regla
        }

        $dueno = DB::table('telefonos')
            ->leftJoin('personas', 'personas.id', '=', 'telefonos.persona_id')
            ->leftJoin('empresas', 'empresas.id', '=', 'telefonos.empresa_id')
            ->whereNull('telefonos.deleted_at')
            ->where('telefonos.numero', $value)
            ->when($this->personaId, fn ($q) => $q->where(fn ($q) => $q->whereNull('telefonos.persona_id')->orWhere('telefonos.persona_id', '!=', $this->personaId)))
            ->when($this->empresaId, fn ($q) => $q->where(fn ($q) => $q->whereNull('telefonos.empresa_id')->orWhere('telefonos.empresa_id', '!=', $this->empresaId)))
            ->first(['empresas.razon_social', 'personas.primer_nombre', 'personas.primer_apellido']);

        if ($dueno !== null) {
            // || no sirve para unir texto en MySQL: el nombre se arma aquí.
            $nombre = $dueno->razon_social ?? trim($dueno->primer_nombre.' '.$dueno->primer_apellido);
            $fail("El teléfono {$value} ya está registrado a nombre de {$nombre}.");
        }
    }
}
