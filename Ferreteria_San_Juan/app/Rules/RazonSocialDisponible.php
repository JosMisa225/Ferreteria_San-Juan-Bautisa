<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Dos empresas distintas no pueden llamarse igual (sin distinguir mayúsculas
 * ni espacios de más). Se ignora la propia empresa: la misma puede ser
 * cliente y proveedor.
 */
class RazonSocialDisponible implements ValidationRule
{
    public function __construct(private ?int $empresaId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }
        $nombre = mb_strtolower(preg_replace('/\s+/u', ' ', trim($value)));

        $otra = DB::table('empresas')->whereRaw('lower(razon_social) = ?', [$nombre])
            ->when($this->empresaId, fn ($q) => $q->where('id', '!=', $this->empresaId))
            ->value('rtn');
        if ($otra !== null) {
            $fail("Ya existe otra empresa con esta razón social (RTN {$otra}).");
        }
    }
}
