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
 * "imagen" guarda la ruta de la foto en el disco local (privado): se
 * muestra con la ruta productos.imagen y solo la cambia ProductoService.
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
        return $this->belongsTo(UnidadMedida::class, 'unidad_medida_id')->withTrashed();
    }

    public function estadoProducto(): BelongsTo
    {
        return $this->belongsTo(EstadoProducto::class, 'estado_producto_id');
    }

    /** Carpeta de las fotos dentro del disco local. */
    public const CARPETA_IMAGENES = 'productos';

    /** URL de la foto para la web o la API (según la petición), o null. */
    public function urlImagen(bool $api = false): ?string
    {
        if (! $this->imagen) {
            return null;
        }
        // ?v= cambia con cada foto nueva: el navegador no muestra la anterior desde su caché.
        $version = substr(md5($this->imagen), 0, 8);

        return route($api ? 'api.productos.imagen' : 'productos.imagen', ['producto' => $this->id, 'v' => $version]);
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
