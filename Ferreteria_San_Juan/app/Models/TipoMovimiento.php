<?php

namespace App\Models;

/**
 * Catálogo: tipos de movimiento de inventario (naturaleza: entrada o salida).
 * Sus relaciones se agregan con el módulo que lo usa.
 */
class TipoMovimiento extends ModelBase
{
    protected $table = 'tipos_movimiento';

    protected $fillable = ['nombre', 'naturaleza'];

    public function esEntrada(): bool
    {
        return $this->naturaleza === 'entrada';
    }
}
