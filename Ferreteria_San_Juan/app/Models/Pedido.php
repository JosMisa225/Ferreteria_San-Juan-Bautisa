<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

/**
 * Pedido para entregar a domicilio o retirar en tienda.
 *
 * Cardinalidades:
 *   Pedido → Cliente, TipoEntrega, Empleado (quien lo registró), EstadoPedido: exactamente 1 (N:1)
 *   Pedido → Venta            0..1 (N:1; existe desde el inicio si es de mostrador, o se genera al entregar)
 *   Pedido → MetodoPago       0..1 (N:1; solo si se paga al recibir)
 *   Pedido → DireccionCliente 0..1 (N:1; solo a domicilio)
 *   Pedido → Ruta             0..1 (N:1; solo a domicilio)
 *   Pedido 1 → DetallePedido 1..N (mínimo una línea, regla de la aplicación)
 *   Pedido 1 → MovimientoInventario 0..N
 *
 * Recibido → Preparando → En ruta → Entregado (en tienda, sin «En ruta»).
 * Preparando puede volver a Recibido (se preparó por error); Recibido y
 * Preparando también pueden pasar a Cancelado.
 *
 * desde_venta: true si entrega una venta ya pagada en la tienda (lo pone el
 * sistema); false si es un encargo por teléfono o WhatsApp que se paga al recibir.
 */
class Pedido extends ModelBase
{
    public const RECIBIDO = 'Recibido';

    public const PREPARANDO = 'Preparando';

    public const EN_RUTA = 'En ruta';

    public const ENTREGADO = 'Entregado';

    public const CANCELADO = 'Cancelado';

    public const DOMICILIO = 'Domicilio';

    protected $table = 'pedidos';

    /** Con una cuenta Repartidor solo existen los pedidos de sus rutas (ver Ruta::booted). */
    protected static function booted(): void
    {
        parent::booted();

        static::addGlobalScope('repartidor', function (Builder $consulta) {
            $usuario = Auth::user();
            if ($usuario instanceof User && $usuario->esRepartidor()) {
                $consulta->whereHas('ruta');
            }
        });
    }

    protected $fillable = [
        'codigo', 'cliente_id', 'desde_venta', 'tipo_entrega_id', 'empleado_id', 'estado_pedido_id',
        'venta_id', 'metodo_pago_id', 'direccion_cliente_id', 'ruta_id',
        'fecha', 'fecha_entrega_estimada', 'fecha_entrega', 'costo_envio', 'observacion',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
            'fecha_entrega_estimada' => 'datetime',
            'fecha_entrega' => 'datetime',
            'costo_envio' => 'decimal:2',
            'desde_venta' => 'boolean',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id')->withTrashed();
    }

    public function tipoEntrega(): BelongsTo
    {
        return $this->belongsTo(TipoEntrega::class, 'tipo_entrega_id')->withTrashed();
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id')->withTrashed();
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoPedido::class, 'estado_pedido_id')->withTrashed();
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id')->withTrashed();
    }

    public function metodoPago(): BelongsTo
    {
        return $this->belongsTo(MetodoPago::class, 'metodo_pago_id')->withTrashed();
    }

    public function direccion(): BelongsTo
    {
        return $this->belongsTo(DireccionCliente::class, 'direccion_cliente_id')->withTrashed();
    }

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(Ruta::class, 'ruta_id')->withTrashed();
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePedido::class, 'pedido_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'pedido_id');
    }

    /** Pedidos pendientes de entrega: ni entregados ni cancelados. */
    public function scopeAbiertos(Builder $consulta): void
    {
        $consulta->whereHas('estado', fn ($e) => $e->whereNotIn('nombre', [self::ENTREGADO, self::CANCELADO]));
    }

    public function tieneEstado(string ...$estados): bool
    {
        return in_array($this->estado?->nombre, $estados, true);
    }

    public function esADomicilio(): bool
    {
        return $this->tipoEntrega?->nombre === self::DOMICILIO;
    }

    /** Entrega una venta del mostrador: sus productos ya están pagados y fuera del inventario. */
    public function esDeMostrador(): bool
    {
        return (bool) $this->desde_venta;
    }

    public function subtotal(): float
    {
        return round($this->detalles->sum(fn ($d) => $d->subtotal()), 2);
    }

    public function impuesto(): float
    {
        return round($this->subtotal() * (float) config('ferreteria.isv'), 2);
    }

    public function totalProductos(): float
    {
        return round($this->subtotal() + $this->impuesto(), 2);
    }

    /** Lo que se cobra al entregar: el envío y, si no están pagados, los productos. */
    public function totalACobrar(): float
    {
        return round(($this->esDeMostrador() ? 0 : $this->totalProductos()) + (float) $this->costo_envio, 2);
    }
}
