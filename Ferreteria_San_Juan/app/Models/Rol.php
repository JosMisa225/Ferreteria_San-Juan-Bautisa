<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Roles de acceso al sistema (Administrador, Cajero/Vendedor, Bodeguero, Repartidor).
 * Rol 1 → Usuario 0..N
 */
class Rol extends ModelBase
{
    // Laravel pluralizaría "rols": se declara la tabla en español.
    protected $table = 'roles';

    /** Único rol que administra empleados y cuentas de acceso. */
    public const ADMINISTRADOR = 'Administrador';

    /** Solo ve las rutas en que va o ha ido y sus pedidos (ver Ruta::booted). */
    public const REPARTIDOR = 'Repartidor';

    protected $fillable = ['nombre'];

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'rol_id');
    }
}
