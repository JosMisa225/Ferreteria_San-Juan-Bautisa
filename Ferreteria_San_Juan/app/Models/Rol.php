<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Roles de acceso al sistema (Administrador, Cajero, Bodeguero, Repartidor).
 * El rol no se elige: sale del cargo del empleado (config/permisos.php, rol_por_cargo).
 * Rol 1 → Usuario 0..N
 */
class Rol extends ModelBase
{
    // Laravel pluralizaría "rols": se declara la tabla en español.
    protected $table = 'roles';

    /** Único rol que administra empleados y cuentas de acceso. */
    public const ADMINISTRADOR = 'Administrador';

    public const CAJERO = 'Cajero';

    public const BODEGUERO = 'Bodeguero';

    /** Solo ve las rutas en que va o ha ido y sus pedidos (ver Ruta::booted). */
    public const REPARTIDOR = 'Repartidor';

    protected $fillable = ['nombre'];

    /** Rol que corresponde a un cargo, o null si ese cargo no tiene acceso al sistema. */
    public static function nombreParaCargo(?string $cargo): ?string
    {
        return config('permisos.rol_por_cargo')[$cargo] ?? null;
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'rol_id');
    }
}
