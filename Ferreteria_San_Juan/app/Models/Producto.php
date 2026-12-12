<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Producto del inventario.
 *
 * Cardinalidades (todas N:1, la clave foránea está en productos):
 *   Producto → Categoria      exactamente 1
 *   Producto → Marca          0..1 (null en productos genéricos)
 *   Producto → UnidadMedida   exactamente 1
 *   Producto → EstadoProducto exactamente 1
 *
 * "existencia" NO es fillable: el saldo solo cambia con movimientos de
 * inventario (compras, ventas, ajustes), para que coincida con el kardex.
 */
class Producto extends ModelBase
{
    protected $table = 'productos';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'categoria_id',
        'marca_id',
        'modelo',
        'medida',
        'unidad_medida_id',
        'estado_producto_id',
        'precio_venta',
        'existencia_minima',
    ];

    protected function casts(): array
    {
        return [
            'precio_venta' => 'decimal:2',
            'existencia' => 'decimal:2',
            'existencia_minima' => 'decimal:2',
        ];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    public function marca(): BelongsTo
    {
        return $this->belongsTo(Marca::class, 'marca_id');
    }

    public function unidadMedida(): BelongsTo
    {
        return $this->belongsTo(UnidadMedida::class, 'unidad_medida_id');
    }

    public function estadoProducto(): BelongsTo
    {
        return $this->belongsTo(EstadoProducto::class, 'estado_producto_id');
    }

    /** true si la existencia llegó al mínimo o por debajo. */
    public function bajoExistencia(): bool
    {
        return (float) $this->existencia <= (float) $this->existencia_minima;
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'producto_id');
    }
}
