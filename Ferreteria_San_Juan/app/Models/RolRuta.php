<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: roles del personal en una ruta.
 * RolRuta 1 → RutaEmpleado 0..N
 */
class RolRuta extends ModelBase
{
    /** Toda ruta lleva exactamente un empleado con este rol. */
    public const CONDUCTOR = 'Conductor';

    /** Rol de los demás empleados de la ruta. */
    public const REPARTIDOR = 'Repartidor';

    /** Va a cargar y descargar; su cargo no tiene cuenta en el sistema. */
    public const AYUDANTE = 'Ayudante';

    protected $table = 'roles_ruta';

    protected $fillable = ['nombre'];

    public function participaciones(): HasMany
    {
        return $this->hasMany(RutaEmpleado::class, 'rol_ruta_id');
    }
}
