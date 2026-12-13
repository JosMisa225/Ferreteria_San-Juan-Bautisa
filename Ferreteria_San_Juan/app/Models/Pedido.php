<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Support\Facades\Auth;

/**
 * Pedido para entregar a domicilio o retirar en tienda.
 *
 * Cardinalidades:
 *   Pedido → Cliente, TipoEntrega, Empleado (quien lo registró), EstadoPedido: exactamente 1 (N:1)
 *   Pedido → Venta            0..1 (N:1; existe desde el inicio si es de mostrador, o se genera al entregar)
 *   Pedido → MetodoPago       0..1 (N:1; solo si se paga al recibir)
 *   Pedido → DireccionCliente 0..1 (N:1; solo a domicilio)
 *   Pedido N:M Ruta a través de EntregaRuta (solo a domicilio): cada viaje y
 *                             su resultado; la ruta actual es el último viaje.
 *   Pedido 1 → DetallePedido 1..N (mínimo una línea, regla de la aplicación)
 *   Pedido 1 → MovimientoInventario 0..N
 *
 * Recibido → Preparando → En ruta → Entregado (en tienda, sin «En ruta»).
 * En ruta → No recibido: llegaron y nadie lo recibió; queda sin entregar ni
 * cobrar y puede salir en otra ruta. Preparando puede volver a Recibido (se
 * preparó por error); Recibido, Preparando y No recibido pueden cancelarse.
 *
 * Quién hace cada paso (rolPuede): el cajero registra; el bodeguero prepara y
 * asigna rutas; el repartidor o conductor marca la entrega a domicilio. En
 * retiro en tienda, cajero y bodeguero preparan y entregan.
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

    /** Llegaron a la dirección y nadie lo recibió: sin entregar ni cobrar. */
    public const NO_RECIBIDO = 'No recibido';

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
        'venta_id', 'metodo_pago_id', 'direccion_cliente_id',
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

    /** Viajes en rutas, del más reciente al más antiguo. */
    public function entregas(): HasMany
    {
        return $this->hasMany(EntregaRuta::class, 'pedido_id')->orderByDesc('id');
    }

    /** Ruta actual: la del último viaje (asignada, en camino o donde terminó). */
    public function ruta(): HasOneThrough
    {
        return $this->hasOneThrough(Ruta::class, EntregaRuta::class, 'pedido_id', 'id', 'id', 'ruta_id')
            ->withTrashed()->latest('entregas_ruta.id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePedido::class, 'pedido_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class, 'pedido_id');
    }

    /** Pedidos pendientes de entrega: ni entregados ni cancelados (No recibido sigue pendiente). */
    public function scopeAbiertos(Builder $consulta): void
    {
        $consulta->whereHas('estado', fn ($e) => $e->whereNotIn('nombre', [self::ENTREGADO, self::CANCELADO]));
    }

    /**
     * ¿Este usuario puede hacer este paso con el pedido? Además del permiso de
     * la ruta (config/permisos.php), depende del tipo de entrega:
     * - preparar / regresar: bodega; el cajero solo en retiro en tienda.
     * - entregar: a domicilio, solo el repartidor (tampoco el administrador);
     *   en tienda, cajero o bodeguero.
     * - no-recibido: solo a domicilio y solo el repartidor.
     * - ruta (asignar): bodega, nunca el cajero.
     */
    public function rolPuede(?User $usuario, string $accion): bool
    {
        if (! $usuario?->puedeUsar('pedidos.'.$accion)) {
            return false;
        }
        $rol = $usuario->rol?->nombre;
        $domicilio = $this->esADomicilio();
        // Las entregas a domicilio las marca solo quien reparte, ni siquiera el administrador.
        if ($domicilio && in_array($accion, ['entregar', 'no-recibido'], true)) {
            return $rol === Rol::REPARTIDOR;
        }
        if ($usuario->esAdministrador()) {
            return true;
        }

        return match ($accion) {
            'preparar', 'regresar' => $rol === Rol::BODEGUERO || ($rol === Rol::CAJERO && ! $domicilio),
            'entregar' => $domicilio ? $rol === Rol::REPARTIDOR : in_array($rol, [Rol::CAJERO, Rol::BODEGUERO], true),
            'no-recibido' => $domicilio && $rol === Rol::REPARTIDOR,
            'ruta', 'ruta-nueva' => $domicilio && $rol === Rol::BODEGUERO,
            default => true,
        };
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
