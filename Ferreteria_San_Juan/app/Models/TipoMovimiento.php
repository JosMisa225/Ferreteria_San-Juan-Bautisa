<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo: tipos de movimiento de inventario (naturaleza: entrada o salida).
 * TipoMovimiento 1 → MovimientoInventario 0..N
 */
class TipoMovimiento extends ModelBase
{
    /** Tipos que se registran a mano en el kardex (sin compra, venta ni pedido). */
    public const AJUSTE_POSITIVO = 'Ajuste positivo';

    public const AJUSTE_NEGATIVO = 'Ajuste negativo';

    public const AJUSTES = [self::AJUSTE_POSITIVO, self::AJUSTE_NEGATIVO];

    protected $table = 'tipos_movimiento';

    protected $fillable = ['nombre', 'naturaleza'];

    public function esEntrada(): bool
    {
        return $this->naturaleza === 'entrada';
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'tipo_movimiento_id');
    }
}
