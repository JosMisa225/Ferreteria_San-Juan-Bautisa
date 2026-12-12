<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * CAI: Clave de Autorización de Impresión del SAR. Define el rango de
 * correlativos que se pueden usar en las facturas y hasta qué fecha.
 * Cai 1 → Factura 0..N
 * (Su CRUD se hará en su propio módulo; aquí solo se usa al facturar.)
 */
class Cai extends ModelBase
{
    public const TIPO_FACTURA = '01';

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
}
