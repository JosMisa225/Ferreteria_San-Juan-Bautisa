<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * CAI: Clave de Autorización de Impresión del SAR. Define el rango de
 * correlativos que se pueden usar en las facturas y hasta qué fecha.
 *
 * Cai 1 → Factura 0..N (la FK cai_id está en facturas).
 * Regla de la aplicación: solo un CAI activo a la vez.
 */
class Cai extends ModelBase
{
    public const TIPO_FACTURA = '01';

    /** Avisar cuando queden estos correlativos o menos. */
    public const AVISO_CORRELATIVOS = 50;

    /** Avisar cuando falten estos días o menos para la fecha límite. */
    public const AVISO_DIAS = 30;

    protected $table = 'cai';

    protected $fillable = [
        'codigo',
        'establecimiento',
        'punto_emision',
        'tipo_documento',
        'rango_inicial',
        'rango_final',
        'fecha_limite_emision',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'rango_inicial' => 'integer',
            'rango_final' => 'integer',
            'fecha_limite_emision' => 'date',
            'activo' => 'boolean',
        ];
    }

    public function facturas(): HasMany
    {
        return $this->hasMany(Factura::class, 'cai_id');
    }

    /** CAI de facturas activo y con fecha límite no vencida. */
    public function scopeVigenteParaFacturar(Builder $consulta): void
    {
        $consulta->where('activo', true)
            ->where('tipo_documento', self::TIPO_FACTURA)
            ->whereDate('fecha_limite_emision', '>=', now()->toDateString());
    }

    /**
     * Agrega "ultimo_correlativo": el mayor correlativo usado, contando
     * facturas en la papelera (su número ya no se puede reutilizar).
     */
    public function scopeConUso(Builder $consulta): void
    {
        $consulta->withMax(['facturas as ultimo_correlativo' => fn ($q) => $q->withTrashed()], 'correlativo');
    }

    /** Se calcula una vez por objeto (no es columna: no se guarda al hacer update). */
    private bool $usoCalculado = false;

    private ?int $ultimo = null;

    public function ultimoCorrelativo(): ?int
    {
        if (! $this->usoCalculado) {
            $valor = array_key_exists('ultimo_correlativo', $this->attributes)
                ? $this->attributes['ultimo_correlativo'] // viene de scopeConUso
                : Factura::withTrashed()->where('cai_id', $this->id)->max('correlativo');
            $this->ultimo = $valor === null ? null : (int) $valor;
            $this->usoCalculado = true;
        }

        return $this->ultimo;
    }

    public function tieneFacturas(): bool
    {
        return $this->ultimoCorrelativo() !== null;
    }

    public function usados(): int
    {
        $ultimo = $this->ultimoCorrelativo();

        return $ultimo === null ? 0 : $ultimo - $this->rango_inicial + 1;
    }

    public function disponibles(): int
    {
        return max(0, $this->rango_final - ($this->ultimoCorrelativo() ?? $this->rango_inicial - 1));
    }

    public function vencido(): bool
    {
        return $this->fecha_limite_emision->lt(now()->startOfDay());
    }

    /** Activo, Inactivo, Vencido o Agotado (en ese orden de prioridad inversa). */
    public function situacion(): string
    {
        return match (true) {
            $this->vencido() => 'Vencido',
            $this->disponibles() === 0 => 'Agotado',
            $this->activo => 'Activo',
            default => 'Inactivo',
        };
    }

    /** Mensaje de alerta si se acaba el rango o se acerca la fecha límite. */
    public function aviso(): ?string
    {
        if ($this->vencido() || $this->disponibles() === 0) {
            return null;
        }
        $dias = (int) now()->startOfDay()->diffInDays($this->fecha_limite_emision);

        return match (true) {
            $this->disponibles() <= self::AVISO_CORRELATIVOS => "Quedan {$this->disponibles()} correlativos.",
            $dias <= self::AVISO_DIAS => "Vence en {$dias} días.",
            default => null,
        };
    }

    /** Número de factura con un correlativo: 000-001-01-00000025 */
    public function numero(int $correlativo): string
    {
        return sprintf('%s-%s-%s-%08d', $this->establecimiento, $this->punto_emision, $this->tipo_documento, $correlativo);
    }
}
